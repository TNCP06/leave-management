<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder demo: bikin aplikasi langsung bisa dijalankan & dipakai untuk
 * presentasi/interview. Data yang dibuat:
 *   - 2 departemen
 *   - 3 tipe cuti (kuota, butuh lampiran, tanpa kuota)
 *   - hari libur nasional 2026 (sampel) untuk membuktikan WorkingDayCalculator
 *   - rantai user: HR admin, supervisor, 2 staff yang melapor ke supervisor
 *   - kuota tahun berjalan untuk tiap staff
 *
 * Semua user demo memakai password: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;

        // ---- Departemen ----------------------------------------------------
        $engineering = Department::create(['code' => 'ENG', 'name' => 'Engineering']);
        $hrDept = Department::create(['code' => 'HRD', 'name' => 'Human Resources']);

        // ---- Tipe cuti -----------------------------------------------------
        $annual = LeaveType::create([
            'code' => 'annual',
            'name' => 'Cuti Tahunan',
            'requires_quota' => true,
            'requires_attachment' => false,
            'default_quota_days' => 12,
            'max_consecutive_days' => 5,
            'is_active' => true,
        ]);

        LeaveType::create([
            'code' => 'sick',
            'name' => 'Cuti Sakit',
            'requires_quota' => true,
            'requires_attachment' => true,        // wajib surat dokter
            'default_quota_days' => 14,
            'max_consecutive_days' => null,
            'is_active' => true,
        ]);

        LeaveType::create([
            'code' => 'unpaid',
            'name' => 'Cuti Tanpa Gaji',
            'requires_quota' => false,            // tidak memotong kuota
            'requires_attachment' => false,
            'default_quota_days' => null,
            'max_consecutive_days' => 30,
            'is_active' => true,
        ]);

        // ---- Hari libur nasional 2026 (sampel) -----------------------------
        // Membuktikan perhitungan hari kerja melewati libur, bukan sekadar selisih tanggal.
        foreach ([
            ["$year-01-01", 'Tahun Baru'],
            ["$year-03-19", 'Hari Raya Nyepi'],
            ["$year-05-01", 'Hari Buruh'],
            ["$year-08-17", 'Hari Kemerdekaan RI'],
            ["$year-12-25", 'Hari Natal'],
        ] as [$date, $name]) {
            Holiday::create(['date' => $date, 'name' => $name, 'is_national' => true]);
        }

        // ---- User: rantai approval ----------------------------------------
        $hr = User::create([
            'employee_number' => 'EMP-00001',
            'name' => 'Hesti (HR Admin)',
            'email' => 'hr@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => UserRole::HrAdmin,
            'department_id' => $hrDept->id,
            'supervisor_id' => null,
            'position' => 'HR Administrator',
            'join_date' => now()->subYears(4),
            'is_active' => true,
        ]);

        $supervisor = User::create([
            'employee_number' => 'EMP-00002',
            'name' => 'Surya (Supervisor)',
            'email' => 'supervisor@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => UserRole::Supervisor,
            'department_id' => $engineering->id,
            'supervisor_id' => null,              // puncak rantai untuk demo
            'position' => 'Engineering Manager',
            'join_date' => now()->subYears(3),
            'is_active' => true,
        ]);

        $staffOne = User::create([
            'employee_number' => 'EMP-00003',
            'name' => 'Tio (Staff)',
            'email' => 'staff@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => UserRole::Staff,
            'department_id' => $engineering->id,
            'supervisor_id' => $supervisor->id,   // melapor ke Surya
            'position' => 'Backend Engineer',
            'join_date' => now()->subYears(1),
            'is_active' => true,
        ]);

        $staffTwo = User::create([
            'employee_number' => 'EMP-00004',
            'name' => 'Dina (Staff)',
            'email' => 'staff2@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => UserRole::Staff,
            'department_id' => $engineering->id,
            'supervisor_id' => $supervisor->id,
            'position' => 'Frontend Engineer',
            'join_date' => now()->subMonths(8),
            'is_active' => true,
        ]);

        // ---- Kuota tahun berjalan untuk tiap staff -------------------------
        // remaining_days TIDAK di-set (generated column dihitung DB).
        foreach ([$staffOne, $staffTwo] as $staff) {
            LeaveQuota::create([
                'user_id' => $staff->id,
                'leave_type_id' => $annual->id,
                'year' => $year,
                'allocated_days' => 12,
                'carried_over_days' => 0,
                'used_days' => 0,
            ]);
        }
    }
}
