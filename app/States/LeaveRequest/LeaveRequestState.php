<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * State machine pengajuan cuti.
 *
 * TANGGUNG JAWAB kelas ini HANYA satu: mendefinisikan transisi mana yang LEGAL.
 * Side-effect (tulis audit, potong kuota, kirim notifikasi, atomicity) BUKAN di sini —
 * itu tugas LeaveApprovalService supaya boundary transaksi terlihat jelas di satu tempat.
 *
 * Dengan allowTransition() di bawah, transisi ilegal (mis. langsung Draft → Approved)
 * akan melempar exception dari spatie secara otomatis — invalid state jadi mustahil.
 */
abstract class LeaveRequestState extends State
{
    public static string $name = '';

    abstract public function label(): string;

    /** Warna badge untuk dashboard. */
    abstract public function color(): string;

    /** State terminal tidak punya transisi keluar. */
    public function isTerminal(): bool
    {
        return false;
    }

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Draft::class)
            // Happy path
            ->allowTransition(Draft::class, PendingSupervisor::class)
            ->allowTransition(PendingSupervisor::class, PendingHr::class)
            ->allowTransition(PendingHr::class, Approved::class)
            // Off-ramp dari step supervisor
            ->allowTransition(PendingSupervisor::class, Rejected::class)
            ->allowTransition(PendingSupervisor::class, Cancelled::class)
            // Off-ramp dari step HR
            ->allowTransition(PendingHr::class, Rejected::class)
            ->allowTransition(PendingHr::class, Cancelled::class);
    }
}
