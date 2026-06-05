<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'employee_number' => 'EMP-'.fake()->unique()->numberBetween(10000, 99999),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => UserRole::Staff,
            'department_id' => Department::factory(),
            'supervisor_id' => null,
            'position' => fake()->jobTitle(),
            'join_date' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'is_active' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function supervisor(): static
    {
        return $this->state(fn () => ['role' => UserRole::Supervisor]);
    }

    public function hrAdmin(): static
    {
        return $this->state(fn () => ['role' => UserRole::HrAdmin]);
    }

    public function reportingTo(User $supervisor): static
    {
        return $this->state(fn () => ['supervisor_id' => $supervisor->id]);
    }
}
