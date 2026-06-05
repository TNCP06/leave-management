<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Approval\ApproveLeaveRequest;
use App\Http\Requests\Approval\RejectLeaveRequest;
use App\Models\LeaveRequest;
use App\Services\Leave\LeaveApprovalService;
use Illuminate\Http\RedirectResponse;

class LeaveApprovalController extends Controller
{
    public function __construct(
        private readonly LeaveApprovalService $service,
    ) {}

    public function approve(ApproveLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $leave = $this->service->approve($leaveRequest, $request->user(), $request->input('note'));

        return back()->with('status', "Pengajuan {$leave->request_number} disetujui.");
    }

    public function reject(RejectLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $leave = $this->service->reject($leaveRequest, $request->user(), $request->validated('note'));

        return back()->with('status', "Pengajuan {$leave->request_number} ditolak.");
    }
}
