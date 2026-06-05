<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

/**
 * Authorization KASAR (berbasis role/kepemilikan). Authz HALUS yang bergantung
 * state (apakah actor = current_approver saat ini) di-cek di LeaveApprovalService,
 * karena itu sebenarnya aturan bisnis, bukan sekadar cek peran.
 */
class LeaveRequestPolicy
{
    public function view(User $user, LeaveRequest $request): bool
    {
        return $user->id === $request->user_id          // pemilik
            || $user->id === $request->current_approver_id // approver saat ini
            || $user->isHrAdmin();                        // HR melihat semua
    }

    public function create(User $user): bool
    {
        return true; // semua karyawan aktif boleh mengajukan cuti
    }

    public function cancel(User $user, LeaveRequest $request): bool
    {
        return $user->id === $request->user_id;
    }

    /** Coarse check; presisi current-approver di-handle service. */
    public function approve(User $user, LeaveRequest $request): bool
    {
        return $user->isSupervisor() || $user->isHrAdmin();
    }
}
