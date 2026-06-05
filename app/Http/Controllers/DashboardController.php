<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard per role. Perhatikan beda query antrian:
 *  - Supervisor: person-specific  → where current_approver_id = saya
 *  - HR        : role-based       → where status = pending_hr (meja bersama)
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $data = match (true) {
            $user->isHrAdmin() => [
                'queue' => LeaveRequest::query()->hrQueue()
                    ->with(['user', 'leaveType'])->latest('submitted_at')->paginate(15),
            ],
            $user->isSupervisor() => [
                'queue' => LeaveRequest::query()->forApproverQueue($user->id)
                    ->with(['user', 'leaveType'])->latest('submitted_at')->paginate(15),
            ],
            default => [
                'requests' => LeaveRequest::query()->forUser($user->id)
                    ->with('leaveType')->latest()->paginate(15),
            ],
        };

        return view('dashboard', $data);
    }
}
