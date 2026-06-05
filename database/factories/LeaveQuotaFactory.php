<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveQuota> */
class LeaveQuotaFactory extends Factory
{
    protected $model = LeaveQuota::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'leave_type_id' => LeaveType::factory(),
            'year' => (int) now()->year,
            'allocated_days' => 12,
            'carried_over_days' => 0,
            'used_days' => 0,
            // remaining_days TIDAK di-set: itu generated column.
        ];
    }
}
