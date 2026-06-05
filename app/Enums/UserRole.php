<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Role fixed (3 saja) → enum lebih bersih daripada spatie/laravel-permission.
 * Kalau suatu saat butuh role dinamis + manajemen permission, baru migrasi ke package.
 */
enum UserRole: string
{
    case Staff = 'staff';
    case Supervisor = 'supervisor';
    case HrAdmin = 'hr_admin';

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staff',
            self::Supervisor => 'Supervisor',
            self::HrAdmin => 'HR Admin',
        };
    }

    public function canApprove(): bool
    {
        return $this !== self::Staff;
    }
}
