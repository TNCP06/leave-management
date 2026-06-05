<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveType> */
class LeaveTypeFactory extends Factory
{
    protected $model = LeaveType::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->randomElement(['Cuti Tahunan', 'Cuti Sakit', 'Cuti Besar']),
            'requires_quota' => true,
            'requires_attachment' => false,
            'default_quota_days' => 12,
            'max_consecutive_days' => null,
            'is_active' => true,
        ];
    }

    public function noQuota(): static
    {
        return $this->state(fn () => ['requires_quota' => false]);
    }

    public function withAttachment(): static
    {
        return $this->state(fn () => ['requires_attachment' => true]);
    }
}
