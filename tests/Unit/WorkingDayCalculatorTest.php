<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Holiday;
use App\Services\Leave\WorkingDayCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Unit test untuk inti perhitungan hari kerja.
 * Menyentuh DB karena membaca tabel holidays, jadi pakai RefreshDatabase.
 *
 * Anchor tanggal (sudah diverifikasi): di tahun 2026, 5 Januari = Senin.
 *   Sen 5, Sel 6, Rab 7, Kam 8, Jum 9, Sab 10, Min 11.
 */
class WorkingDayCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private WorkingDayCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new WorkingDayCalculator;
    }

    public function test_counts_full_work_week_as_five_days(): void
    {
        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-05'), // Senin
            Carbon::parse('2026-01-09'), // Jumat
        );

        $this->assertSame(5.0, $days);
    }

    public function test_skips_weekend_within_range(): void
    {
        // Senin s/d Minggu: 5 hari kerja, Sabtu & Minggu dilewati.
        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-05'), // Senin
            Carbon::parse('2026-01-11'), // Minggu
        );

        $this->assertSame(5.0, $days);
    }

    public function test_skips_holidays_within_range(): void
    {
        // Libur di hari Rabu 7 Jan → minggu kerja jadi 4 hari.
        Holiday::create(['date' => '2026-01-07', 'name' => 'Libur Uji', 'is_national' => true]);

        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-05'), // Senin
            Carbon::parse('2026-01-09'), // Jumat
        );

        $this->assertSame(4.0, $days);
    }

    public function test_single_working_day_counts_as_one(): void
    {
        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-05'),
            Carbon::parse('2026-01-05'),
        );

        $this->assertSame(1.0, $days);
    }

    public function test_single_weekend_day_counts_as_zero(): void
    {
        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-10'), // Sabtu
            Carbon::parse('2026-01-10'),
        );

        $this->assertSame(0.0, $days);
    }

    public function test_reversed_range_returns_zero(): void
    {
        $days = $this->calculator->countWorkingDays(
            Carbon::parse('2026-01-09'),
            Carbon::parse('2026-01-05'),
        );

        $this->assertSame(0.0, $days);
    }
}
