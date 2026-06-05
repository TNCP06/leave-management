<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalAction;
use App\Exceptions\Leave\InvalidStateTransitionException;
use App\Exceptions\Leave\NotCurrentApproverException;
use App\Models\Department;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Leave\LeaveApprovalService;
use App\Services\Leave\LeaveRequestService;
use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\Rejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ENGINE WORKFLOW APPROVAL — test paling penting.
 *
 * Memverifikasi dua pilar korektnes BPM/ERP lewat efek yang ter-commit:
 *   - alur dua tahap (supervisor → HR) berjalan & status berpindah benar,
 *   - kuota dipotong TEPAT SEKALI dan HANYA saat HR finalisasi,
 *   - reject tidak menyentuh kuota,
 *   - otorisasi state-dependent: bukan approver saat ini → ditolak,
 *   - transisi terminal/ilegal → ditolak,
 *   - jejak audit append-only tercatat lengkap.
 *
 * (Atomicity rollback & concurrency lock dijelaskan di README; di test ini kami
 *  fokus ke hasil yang dapat diobservasi setelah commit savepoint.)
 */
class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private LeaveRequestService $requestService;

    private LeaveApprovalService $approvalService;

    private User $supervisor;

    private User $hr;

    private User $staff;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();
        $this->requestService = app(LeaveRequestService::class);
        $this->approvalService = app(LeaveApprovalService::class);

        $dept = Department::factory()->create();
        $this->supervisor = User::factory()->supervisor()->create(['department_id' => $dept->id]);
        $this->hr = User::factory()->hrAdmin()->create(['department_id' => $dept->id]);
        $this->staff = User::factory()
            ->reportingTo($this->supervisor)
            ->create(['department_id' => $dept->id]);

        $this->annual = LeaveType::factory()->create([
            'code' => 'annual',
            'requires_quota' => true,
            'max_consecutive_days' => 5,
        ]);

        LeaveQuota::factory()->create([
            'user_id' => $this->staff->id,
            'leave_type_id' => $this->annual->id,
            'year' => (int) now()->year,
            'allocated_days' => 12,
            'used_days' => 0,
        ]);
    }

    /** Submit pengajuan 3 hari kerja (8–10 Jun 2026) lewat service. */
    private function submitThreeDayRequest(?LeaveType $type = null): LeaveRequest
    {
        return $this->requestService->submit($this->staff, [
            'leave_type_id' => ($type ?? $this->annual)->id,
            'start_date' => '2026-06-08',
            'end_date' => '2026-06-10',
            'reason' => 'Keperluan keluarga',
        ]);
    }

    private function remainingDays(): float
    {
        return (float) LeaveQuota::where('user_id', $this->staff->id)->value('remaining_days');
    }

    public function test_supervisor_approval_moves_to_hr_queue_without_deducting_quota(): void
    {
        $request = $this->submitThreeDayRequest();

        $this->approvalService->approve($request, $this->supervisor);

        $request->refresh();
        $this->assertInstanceOf(PendingHr::class, $request->status);
        $this->assertNull($request->current_approver_id);   // antrian HR = role-based
        $this->assertSame(12.0, $this->remainingDays());     // belum dipotong
    }

    public function test_full_flow_approves_and_deducts_quota_exactly_once(): void
    {
        $request = $this->submitThreeDayRequest();

        $this->approvalService->approve($request, $this->supervisor); // → pending_hr
        $this->approvalService->approve($request, $this->hr);         // → approved

        $request->refresh();
        $this->assertInstanceOf(Approved::class, $request->status);
        $this->assertNotNull($request->decided_at);
        $this->assertSame(9.0, $this->remainingDays());      // 12 - 3, dipotong sekali
    }

    public function test_full_audit_trail_is_recorded_in_order(): void
    {
        $request = $this->submitThreeDayRequest();
        $this->approvalService->approve($request, $this->supervisor);
        $this->approvalService->approve($request, $this->hr);

        $trail = $request->approvals()->get();
        $this->assertCount(3, $trail);

        // Submit → Approve(supervisor) → Approve(HR)
        $this->assertSame(ApprovalAction::Submit, $trail[0]->action);
        $this->assertSame('pending_supervisor', $trail[0]->to_status);

        $this->assertSame(ApprovalAction::Approve, $trail[1]->action);
        $this->assertSame('supervisor', $trail[1]->step);
        $this->assertSame('pending_hr', $trail[1]->to_status);

        $this->assertSame(ApprovalAction::Approve, $trail[2]->action);
        $this->assertSame('hr', $trail[2]->step);
        $this->assertSame('approved', $trail[2]->to_status);
        // Metadata HR mencatat jumlah hari yang dipotong.
        $this->assertSame(3.0, (float) $trail[2]->metadata['deducted_days']);
    }

    public function test_supervisor_rejection_ends_flow_and_leaves_quota_intact(): void
    {
        $request = $this->submitThreeDayRequest();

        $this->approvalService->reject($request, $this->supervisor, 'Tim sedang sprint rilis.');

        $request->refresh();
        $this->assertInstanceOf(Rejected::class, $request->status);
        $this->assertNull($request->current_approver_id);
        $this->assertSame(12.0, $this->remainingDays());     // tidak tersentuh
    }

    public function test_hr_can_reject_after_supervisor_approval(): void
    {
        $request = $this->submitThreeDayRequest();
        $this->approvalService->approve($request, $this->supervisor); // → pending_hr

        $this->approvalService->reject($request, $this->hr, 'Dokumen pendukung kurang.');

        $request->refresh();
        $this->assertInstanceOf(Rejected::class, $request->status);
        $this->assertSame(12.0, $this->remainingDays());
    }

    public function test_user_who_is_not_the_assigned_supervisor_cannot_approve(): void
    {
        $otherSupervisor = User::factory()->supervisor()->create();
        $request = $this->submitThreeDayRequest(); // approver = $this->supervisor

        $this->expectException(NotCurrentApproverException::class);

        $this->approvalService->approve($request, $otherSupervisor);
    }

    public function test_non_hr_user_cannot_finalize_a_pending_hr_request(): void
    {
        $request = $this->submitThreeDayRequest();
        $this->approvalService->approve($request, $this->supervisor); // → pending_hr

        // Supervisor (bukan HR) mencoba finalisasi tahap HR.
        $this->expectException(NotCurrentApproverException::class);

        $this->approvalService->approve($request, $this->supervisor);
    }

    public function test_cannot_approve_a_terminal_request(): void
    {
        $request = LeaveRequest::factory()->approved()->create([
            'user_id' => $this->staff->id,
            'leave_type_id' => $this->annual->id,
        ]);

        $this->expectException(InvalidStateTransitionException::class);

        $this->approvalService->approve($request, $this->hr);
    }

    public function test_no_quota_leave_type_skips_deduction(): void
    {
        $unpaid = LeaveType::factory()->noQuota()->create([
            'code' => 'unpaid',
            'max_consecutive_days' => 30,
        ]);

        $request = $this->submitThreeDayRequest($unpaid);
        $this->approvalService->approve($request, $this->supervisor);
        $this->approvalService->approve($request, $this->hr);

        $request->refresh();
        $this->assertInstanceOf(Approved::class, $request->status);
        // Kuota cuti tahunan tetap penuh; tipe unpaid tidak memotong apa pun.
        $this->assertSame(12.0, $this->remainingDays());
    }
}
