<?php

declare(strict_types=1);

namespace App\Services\Leave;

use App\Enums\ApprovalAction;
use App\Events\LeaveRequestStateChanged;
use App\Exceptions\Leave\InvalidStateTransitionException;
use App\Exceptions\Leave\NotCurrentApproverException;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\User;
use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\PendingSupervisor;
use App\States\LeaveRequest\Rejected;
use Illuminate\Support\Facades\DB;

/**
 * ENGINE WORKFLOW APPROVAL.
 *
 * State machine menjawab "transisi ini legal?"; service ini menjawab
 * "lakukan side-effect-nya" dengan dua jaminan korektnes untuk BPM/ERP:
 *
 *   1. ATOMICITY  — perubahan status + baris audit + pemotongan kuota
 *                   commit bareng atau rollback bareng (satu DB transaction).
 *   2. CONCURRENCY— baris request dikunci (lockForUpdate) sepanjang transaksi,
 *                   dan pemotongan kuota juga mengunci baris kuota, sehingga dua
 *                   approval paralel tidak bisa double-deduct / saldo minus.
 *
 * Notifikasi dikirim SETELAH commit (event implements ShouldDispatchAfterCommit).
 */
class LeaveApprovalService
{
    public function __construct(
        private readonly LeaveQuotaService $quotaService,
    ) {}

    public function approve(LeaveRequest $request, User $actor, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $actor, $note) {
            // Kunci baris request → serialisasi approval pada pengajuan yang sama.
            $request = LeaveRequest::query()->lockForUpdate()->findOrFail($request->id);
            $current = $request->status;

            // --- Step 1: Supervisor menyetujui → masuk antrian HR ---------
            if ($current instanceof PendingSupervisor) {
                $this->assertIsCurrentApprover($request, $actor);

                $from = $current::$name;
                $request->status->transitionTo(PendingHr::class);
                $request->current_approver_id = null; // null = antrian HR (role-based)
                $request->save();

                $this->recordAudit($request, $actor, ApprovalAction::Approve, 'supervisor', $from, PendingHr::$name, $note);
                event(new LeaveRequestStateChanged($request, $actor, ApprovalAction::Approve));

                return $request;
            }

            // --- Step 2: HR finalisasi → potong kuota & selesai -----------
            if ($current instanceof PendingHr) {
                $this->assertIsHrApprover($actor);

                $from = $current::$name;

                // Pemotongan kuota HANYA di approve final, dengan lock baris kuota.
                if ($request->leaveType->requires_quota) {
                    $this->quotaService->deduct(
                        $request->user_id,
                        $request->leave_type_id,
                        $request->start_date->year,
                        $request->total_days,
                    );
                }

                $request->status->transitionTo(Approved::class);
                $request->decided_at = now();
                $request->save();

                $this->recordAudit(
                    $request,
                    $actor,
                    ApprovalAction::Approve,
                    'hr',
                    $from,
                    Approved::$name,
                    $note,
                    metadata: ['deducted_days' => $request->total_days],
                );
                event(new LeaveRequestStateChanged($request, $actor, ApprovalAction::Approve));

                return $request;
            }

            // State terminal atau Draft → approve tidak valid.
            throw InvalidStateTransitionException::from($current::$name, 'approve');
        });
    }

    public function reject(LeaveRequest $request, User $actor, string $note): LeaveRequest
    {
        return DB::transaction(function () use ($request, $actor, $note) {
            $request = LeaveRequest::query()->lockForUpdate()->findOrFail($request->id);
            $current = $request->status;

            if ($current instanceof PendingSupervisor) {
                $this->assertIsCurrentApprover($request, $actor);
                $step = 'supervisor';
            } elseif ($current instanceof PendingHr) {
                $this->assertIsHrApprover($actor);
                $step = 'hr';
            } else {
                throw InvalidStateTransitionException::from($current::$name, 'reject');
            }

            $from = $current::$name;
            $request->status->transitionTo(Rejected::class);
            $request->current_approver_id = null;
            $request->decided_at = now();
            $request->save();

            // Reject tidak menyentuh kuota (pemotongan hanya terjadi saat Approved).
            $this->recordAudit($request, $actor, ApprovalAction::Reject, $step, $from, Rejected::$name, $note);
            event(new LeaveRequestStateChanged($request, $actor, ApprovalAction::Reject));

            return $request;
        });
    }

    /**
     * Authz STATE-DEPENDENT (bukan sekadar cek role): actor harus benar-benar
     * approver yang ditunjuk request ini saat ini. Ini aturan bisnis, jadi
     * di-cek ulang di service walau Policy juga sudah mengecek (defense-in-depth).
     */
    private function assertIsCurrentApprover(LeaveRequest $request, User $actor): null
    {
        if ($request->current_approver_id !== $actor->id) {
            throw NotCurrentApproverException::make();
        }

        return null;
    }

    private function assertIsHrApprover(User $actor): null
    {
        if (! $actor->isHrAdmin()) {
            throw NotCurrentApproverException::make();
        }

        return null;
    }

    private function recordAudit(
        LeaveRequest $request,
        User $actor,
        ApprovalAction $action,
        string $step,
        string $from,
        string $to,
        ?string $note = null,
        ?array $metadata = null,
    ): void {
        LeaveApproval::create([
            'leave_request_id' => $request->id,
            'actor_id' => $actor->id,
            'step' => $step,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'metadata' => $metadata,
        ]);
    }
}
