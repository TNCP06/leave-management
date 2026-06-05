<?php

declare(strict_types=1);

namespace App\Services\Leave;

use App\Enums\ApprovalAction;
use App\Events\LeaveRequestStateChanged;
use App\Exceptions\Leave\InvalidStateTransitionException;
use App\Exceptions\Leave\MissingSupervisorException;
use App\Exceptions\Leave\NotCurrentApproverException;
use App\Exceptions\Leave\OverlappingLeaveException;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\States\LeaveRequest\Cancelled;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\PendingSupervisor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Use case sisi PEMOHON: submit & cancel.
 *
 * Catatan pembagian guard (poin interview):
 *  - Validasi BENTUK/FORMAT (tanggal valid, field terisi) → Form Request.
 *  - Validasi STATE BISNIS (punya supervisor, ada hari kerja, kuota cukup,
 *    tidak overlap) → di sini, karena butuh state DB + transaksi.
 */
class LeaveRequestService
{
    public function __construct(
        private readonly WorkingDayCalculator $calculator,
        private readonly LeaveQuotaService $quotaService,
    ) {}

    /**
     * @param  array{leave_type_id:int,start_date:string,end_date:string,reason:string,attachment_path?:string|null}  $data
     */
    public function submit(User $requester, array $data): LeaveRequest
    {
        $type = LeaveType::query()->active()->findOrFail($data['leave_type_id']);

        // Guard 1: pemohon harus punya supervisor (step approval pertama person-specific).
        if (! $requester->supervisor_id) {
            throw MissingSupervisorException::make();
        }

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        // Guard 2: rentang harus mengandung hari kerja (holiday-aware).
        $totalDays = $this->calculator->countWorkingDays($start, $end);
        if ($totalDays <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang tanggal tidak mengandung hari kerja (semua weekend/libur).',
            ]);
        }

        // Guard 3: batas hari berturut-turut sesuai kebijakan tipe cuti.
        if ($type->max_consecutive_days && $totalDays > $type->max_consecutive_days) {
            throw ValidationException::withMessages([
                'end_date' => "Melebihi batas {$type->max_consecutive_days} hari untuk cuti {$type->name}.",
            ]);
        }

        // Guard 4: kuota cukup (hanya untuk tipe yang requires_quota). Cek read-only di sini;
        // pemotongan + lock terjadi saat HR approve final.
        if ($type->requires_quota) {
            $this->quotaService->assertSufficient($requester, $type, $start->year, $totalDays);
        }

        return DB::transaction(function () use ($requester, $type, $start, $end, $totalDays, $data) {
            // Guard 5: cek overlap DI DALAM transaksi (hindari race dua submit barengan).
            $overlaps = LeaveRequest::query()
                ->overlapping($requester->id, $start->toDateString(), $end->toDateString())
                ->lockForUpdate()
                ->exists();

            if ($overlaps) {
                throw OverlappingLeaveException::make();
            }

            $request = new LeaveRequest([
                'user_id' => $requester->id,
                'leave_type_id' => $type->id,
                'start_date' => $start,
                'end_date' => $end,
                'total_days' => $totalDays,                 // SNAPSHOT
                'reason' => $data['reason'],
                'attachment_path' => $data['attachment_path'] ?? null,
            ]);
            $request->request_number = $this->generateRequestNumber($start->year);
            $request->save(); // status default = Draft (dari konfigurasi state machine)

            // Transisi lewat state machine: Draft → PendingSupervisor.
            // Kalau transisi ilegal, spatie melempar exception → rollback otomatis.
            $request->status->transitionTo(PendingSupervisor::class);
            $request->current_approver_id = $requester->supervisor_id; // person-specific
            $request->submitted_at = now();
            $request->save();

            $this->recordAudit(
                $request,
                $requester,
                ApprovalAction::Submit,
                step: 'staff',
                from: 'draft',
                to: PendingSupervisor::$name,
            );

            // Event after-commit → notifikasi ke supervisor.
            event(new LeaveRequestStateChanged($request, $requester, ApprovalAction::Submit));

            return $request;
        });
    }

    /** Pemohon membatalkan pengajuan yang masih berjalan (belum terminal). */
    public function cancel(LeaveRequest $request, User $actor, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $actor, $note) {
            $request = LeaveRequest::query()->lockForUpdate()->findOrFail($request->id);

            // Authz state-dependent: hanya pemilik yang boleh cancel.
            if ($request->user_id !== $actor->id) {
                throw NotCurrentApproverException::make();
            }

            $current = $request->status;
            if (! ($current instanceof PendingSupervisor || $current instanceof PendingHr)) {
                throw InvalidStateTransitionException::from($current::$name, 'cancel');
            }

            $from = $current::$name;
            $request->status->transitionTo(Cancelled::class);
            $request->current_approver_id = null;
            $request->decided_at = now();
            $request->save();

            $this->recordAudit($request, $actor, ApprovalAction::Cancel, 'staff', $from, Cancelled::$name, $note);

            event(new LeaveRequestStateChanged($request, $actor, ApprovalAction::Cancel));

            return $request;
        });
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

    /**
     * Nomor dokumen ERP: LR-2026-00042.
     * Sequence pakai count per tahun di dalam transaksi; UNIQUE constraint di DB
     * jadi jaring pengaman. Cukup untuk volume submission cuti. Kalau butuh
     * sequence strict high-concurrency, ganti ke tabel counter / DB sequence.
     */
    private function generateRequestNumber(int $year): string
    {
        $sequence = LeaveRequest::query()
            ->whereYear('created_at', $year)
            ->count() + 1;

        return sprintf('LR-%d-%05d', $year, $sequence);
    }
}
