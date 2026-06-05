<?php

declare(strict_types=1);

namespace App\Services\Leave;

use App\Exceptions\Leave\InsufficientQuotaException;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\User;

/**
 * Semua mutasi kuota lewat sini. Pemisahan ini bikin aturan kuota
 * (locking, validasi saldo) terpusat dan gampang di-unit-test.
 */
class LeaveQuotaService
{
    /** Cek saldo cukup TANPA mengunci/mengubah — dipakai sebagai guard saat submit. */
    public function assertSufficient(User $user, LeaveType $type, int $year, float $days): void
    {
        $quota = LeaveQuota::query()
            ->forUserYear($user->id, $type->id, $year)
            ->first();

        $remaining = $quota !== null ? $quota->remaining_days : 0.0;

        if ($remaining < $days) {
            throw InsufficientQuotaException::for($days, $remaining);
        }
    }

    /**
     * Potong kuota dengan PESSIMISTIC LOCK.
     * WAJIB dipanggil dari dalam DB transaction (lihat LeaveApprovalService),
     * supaya lock baris ditahan sampai commit dan dua approval paralel tidak
     * bisa double-deduct / membuat saldo minus.
     */
    public function deduct(int $userId, int $leaveTypeId, int $year, float $days): void
    {
        $quota = LeaveQuota::query()
            ->where('user_id', $userId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->lockForUpdate()           // SELECT ... FOR UPDATE
            ->first();

        if (! $quota) {
            throw InsufficientQuotaException::for($days, 0.0);
        }

        // remaining_days dibaca dari baris yang sudah terkunci (nilai terbaru).
        if ($quota->remaining_days < $days) {
            throw InsufficientQuotaException::for($days, $quota->remaining_days);
        }

        $quota->used_days += $days;
        $quota->save(); // DB menghitung ulang remaining_days (generated column)
    }

    /** Kembalikan kuota — mis. saat cuti yang sudah disetujui dibatalkan (Layer 3). */
    public function restore(int $userId, int $leaveTypeId, int $year, float $days): void
    {
        $quota = LeaveQuota::query()
            ->where('user_id', $userId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($quota) {
            $quota->used_days = max(0, $quota->used_days - $days);
            $quota->save();
        }
    }
}
