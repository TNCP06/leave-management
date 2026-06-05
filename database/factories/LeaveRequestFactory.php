<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\Draft;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\PendingSupervisor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<LeaveRequest> */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        $start = Carbon::parse(fake()->dateTimeBetween('+1 week', '+1 month'));
        $end = $start->copy()->addDays(2);

        return [
            'request_number' => 'LR-'.now()->year.'-'.fake()->unique()->numberBetween(10000, 99999),
            'user_id' => User::factory(),
            'leave_type_id' => LeaveType::factory(),
            'current_approver_id' => null,
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => 3,
            'reason' => fake()->sentence(),
            'status' => Draft::class,
            'submitted_at' => null,
            'decided_at' => null,
        ];
    }

    public function pendingSupervisor(?User $approver = null): static
    {
        return $this->state(fn () => [
            'status' => PendingSupervisor::class,
            'current_approver_id' => $approver?->id,
            'submitted_at' => now(),
        ]);
    }

    public function pendingHr(): static
    {
        return $this->state(fn () => [
            'status' => PendingHr::class,
            'current_approver_id' => null,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => Approved::class,
            'current_approver_id' => null,
            'decided_at' => now(),
        ]);
    }
}
