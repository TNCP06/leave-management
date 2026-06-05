<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\ApprovalAction;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Satu event untuk semua perpindahan state (submit/approve/reject/cancel).
 *
 * ShouldDispatchAfterCommit: walau di-dispatch DI DALAM DB transaction service,
 * listener baru jalan SETELAH commit sukses. Jadi notifikasi tidak akan terkirim
 * untuk transisi yang ternyata di-rollback.
 */
class LeaveRequestStateChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LeaveRequest $leaveRequest,
        public readonly User $actor,
        public readonly ApprovalAction $action,
    ) {}
}
