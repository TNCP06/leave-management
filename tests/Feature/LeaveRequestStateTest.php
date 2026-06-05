<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\Cancelled;
use App\States\LeaveRequest\Draft;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\PendingSupervisor;
use App\States\LeaveRequest\Rejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;
use Tests\TestCase;

/**
 * Membuktikan bahwa state machine MENOLAK transisi ilegal. Ini fondasi
 * korektnes workflow: alur tidak bisa "loncat" (mis. langsung Draft→Approved)
 * sekalipun ada bug di layer atas.
 */
class LeaveRequestStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_request_starts_in_draft(): void
    {
        $request = LeaveRequest::factory()->create();

        $this->assertInstanceOf(Draft::class, $request->status);
    }

    public function test_draft_can_transition_to_pending_supervisor(): void
    {
        $request = LeaveRequest::factory()->create();

        $request->status->transitionTo(PendingSupervisor::class);

        $this->assertInstanceOf(PendingSupervisor::class, $request->fresh()->status);
    }

    public function test_illegal_jump_from_draft_to_approved_is_blocked(): void
    {
        $request = LeaveRequest::factory()->create();

        $this->expectException(CouldNotPerformTransition::class);

        $request->status->transitionTo(Approved::class);
    }

    public function test_terminal_states_cannot_transition_further(): void
    {
        $request = LeaveRequest::factory()->approved()->create();

        $this->expectException(CouldNotPerformTransition::class);

        $request->status->transitionTo(PendingSupervisor::class);
    }

    public function test_states_report_terminality_correctly(): void
    {
        // Pakai cast Eloquent sungguhan (bukan konstruksi State manual) supaya
        // test tidak bergantung pada detail constructor internal spatie.
        $terminal = [Approved::class, Rejected::class, Cancelled::class];
        foreach ($terminal as $state) {
            $request = LeaveRequest::factory()->create(['status' => $state]);
            $this->assertTrue($request->status->isTerminal(), "{$state} seharusnya terminal");
        }

        $nonTerminal = [Draft::class, PendingSupervisor::class, PendingHr::class];
        foreach ($nonTerminal as $state) {
            $request = LeaveRequest::factory()->create(['status' => $state]);
            $this->assertFalse($request->status->isTerminal(), "{$state} seharusnya non-terminal");
        }
    }
}
