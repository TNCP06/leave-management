<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ApprovalAction;
use App\Enums\UserRole;
use App\Events\LeaveRequestStateChanged;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\PendingHr;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Listener queued (async) — dieksekusi setelah commit transaksi service.
 * Menentukan siapa yang perlu diberi tahu berdasarkan aksi & state baru.
 *
 * Di Laravel 11+ listener ini auto-discovered dari type-hint event pada handle().
 */
class SendLeaveStatusNotification implements ShouldQueue
{
    public function handle(LeaveRequestStateChanged $event): void
    {
        $request = $event->leaveRequest;

        [$recipients, $message] = $this->resolve($request, $event->action);

        if ($recipients->isNotEmpty()) {
            Notification::send(
                $recipients,
                new LeaveStatusNotification($request, $event->action, $message),
            );
        }
    }

    /**
     * @return array{0:Collection<int,User>,1:string}
     */
    private function resolve(LeaveRequest $request, ApprovalAction $action): array
    {
        $requester = $request->user;
        $number = $request->request_number;

        return match ($action) {
            // Baru disubmit → beri tahu supervisor (current approver).
            ApprovalAction::Submit => [
                collect([$request->currentApprover])->filter(),
                "Pengajuan cuti baru {$number} dari {$requester->name} menunggu persetujuan Anda.",
            ],

            ApprovalAction::Approve => $request->status instanceof PendingHr
                // Disetujui supervisor → antrian HR + kabari pemohon.
                ? [
                    User::query()->active()->where('role', UserRole::HrAdmin)->get()->push($requester),
                    "Pengajuan {$number} disetujui supervisor, menunggu finalisasi HR.",
                ]
                // Disetujui HR (final) → kabari pemohon.
                : [
                    collect([$requester]),
                    $request->status instanceof Approved
                        ? "Pengajuan cuti {$number} telah DISETUJUI."
                        : "Status pengajuan {$number} diperbarui.",
                ],

            ApprovalAction::Reject => [
                collect([$requester]),
                "Pengajuan cuti {$number} DITOLAK.",
            ],

            ApprovalAction::Cancel => [
                collect([$requester]),
                "Pengajuan cuti {$number} telah dibatalkan.",
            ],
        };
    }
}
