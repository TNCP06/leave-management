<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LeaveRequest\StoreLeaveRequestRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controller TIPIS: hanya menerjemahkan HTTP <-> domain.
 * Tidak ada business logic, tidak ada query Eloquent kecuali untuk read sederhana.
 */
class LeaveRequestController extends Controller
{
    public function __construct(
        private readonly LeaveRequestService $service,
    ) {}

    public function index(Request $request): View
    {
        $requests = LeaveRequest::query()
            ->forUser($request->user()->id)
            ->with('leaveType')
            ->latest()
            ->paginate(15);

        return view('leave.index', compact('requests'));
    }

    public function create(): View
    {
        return view('leave.create', [
            'types' => LeaveType::query()->active()->get(),
        ]);
    }

    public function store(StoreLeaveRequestRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['leave_type_id', 'start_date', 'end_date', 'reason']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('attachments');
        }

        // Semua business logic & guard ada di service. Exception domain
        // di-render otomatis (lihat LeaveDomainException::render).
        $leave = $this->service->submit($request->user(), $data);

        return redirect()
            ->route('leave.show', $leave)
            ->with('status', "Pengajuan {$leave->request_number} berhasil dikirim.");
    }

    public function show(LeaveRequest $leaveRequest): View
    {
        Gate::authorize('view', $leaveRequest);

        $leaveRequest->load(['leaveType', 'user', 'currentApprover', 'approvals.actor']);

        return view('leave.show', ['leave' => $leaveRequest]);
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);

        $this->service->cancel($leaveRequest, $request->user(), $request->input('note'));

        return back()->with('status', 'Pengajuan dibatalkan.');
    }
}
