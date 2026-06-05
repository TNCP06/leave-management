<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalAction;
use App\Exceptions\Leave\InsufficientQuotaException;
use App\Exceptions\Leave\MissingSupervisorException;
use App\Exceptions\Leave\OverlappingLeaveException;
use App\Models\Department;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Leave\LeaveRequestService;
use App\States\LeaveRequest\PendingSupervisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Use case PEMOHON. Fokus pada guard bisnis di LeaveRequestService::submit()
 * dan efek yang ter-commit (status, approver, snapshot total_days, audit).
 *
 * Tanggal uji: "hari ini" 3 Jun 2026 (Rabu). 8 Jun = Senin → 8–10 Jun = 3 hari kerja.
 */
class SubmitLeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private LeaveRequestService $service;

    private User $supervisor;

    private User $staff;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(LeaveRequestService::class);

        $dept = Department::factory()->create();
        $this->supervisor = User::factory()->supervisor()->create(['department_id' => $dept->id]);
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

    private function payload(array $override = []): array
    {
        return array_merge([
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-06-08', // Senin
            'end_date' => '2026-06-10',   // Rabu  → 3 hari kerja
            'reason' => 'Keperluan keluarga',
        ], $override);
    }

    public function test_staff_submits_and_request_enters_supervisor_queue(): void
    {
        $request = $this->service->submit($this->staff, $this->payload());

        $this->assertInstanceOf(PendingSupervisor::class, $request->status);
        $this->assertSame($this->supervisor->id, $request->current_approver_id);
        $this->assertSame(3.0, $request->total_days);          // SNAPSHOT hari kerja
        $this->assertNotNull($request->submitted_at);
        $this->assertMatchesRegularExpression('/^LR-\d{4}-\d{5}$/', $request->request_number);
    }

    public function test_submission_does_not_deduct_quota_yet(): void
    {
        $this->service->submit($this->staff, $this->payload());

        // Pemotongan kuota hanya saat HR approve final, bukan saat submit.
        $quota = LeaveQuota::where('user_id', $this->staff->id)->first();
        $this->assertSame(0.0, $quota->used_days);
    }

    public function test_submission_writes_an_audit_row(): void
    {
        $request = $this->service->submit($this->staff, $this->payload());

        $audit = $request->approvals()->first();
        $this->assertNotNull($audit);
        $this->assertSame(ApprovalAction::Submit, $audit->action);
        $this->assertSame('draft', $audit->from_status);
        $this->assertSame('pending_supervisor', $audit->to_status);
        $this->assertSame($this->staff->id, $audit->actor_id);
    }

    public function test_staff_without_supervisor_cannot_submit(): void
    {
        $orphan = User::factory()->create(['supervisor_id' => null]);
        LeaveQuota::factory()->create([
            'user_id' => $orphan->id,
            'leave_type_id' => $this->annual->id,
            'year' => (int) now()->year,
            'allocated_days' => 12,
        ]);

        $this->expectException(MissingSupervisorException::class);

        $this->service->submit($orphan, $this->payload());
    }

    public function test_overlapping_request_is_rejected(): void
    {
        // Pengajuan aktif yang sudah ada untuk tanggal yang sama.
        LeaveRequest::factory()
            ->pendingSupervisor($this->supervisor)
            ->create([
                'user_id' => $this->staff->id,
                'leave_type_id' => $this->annual->id,
                'start_date' => '2026-06-08',
                'end_date' => '2026-06-10',
                'total_days' => 3,
            ]);

        $this->expectException(OverlappingLeaveException::class);

        // Tumpang tindih: 9–11 Jun beririsan dengan 8–10 Jun.
        $this->service->submit($this->staff, $this->payload([
            'start_date' => '2026-06-09',
            'end_date' => '2026-06-11',
        ]));
    }

    public function test_insufficient_quota_blocks_submission(): void
    {
        // Sisa kuota hanya 2 hari, pengajuan butuh 3 hari kerja.
        LeaveQuota::where('user_id', $this->staff->id)->update([
            'allocated_days' => 2,
            'used_days' => 0,
        ]);

        $this->expectException(InsufficientQuotaException::class);

        $this->service->submit($this->staff, $this->payload());
    }

    public function test_exceeding_max_consecutive_days_is_rejected(): void
    {
        // max_consecutive_days = 5. 8–15 Jun = 6 hari kerja (Sen–Jum + Sen, weekend dilewati).
        $this->expectException(ValidationException::class);

        $this->service->submit($this->staff, $this->payload([
            'start_date' => '2026-06-08',
            'end_date' => '2026-06-15',
        ]));
    }
}
