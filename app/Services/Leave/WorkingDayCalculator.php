<?php

declare(strict_types=1);

namespace App\Services\Leave;

use App\Models\Holiday;
use Illuminate\Support\Carbon;

/**
 * Menghitung JUMLAH HARI KERJA dalam rentang tanggal — bukan sekadar
 * selisih kalender. Melewati Sabtu/Minggu dan hari libur dari tabel holidays.
 *
 * Inilah alasan total_days perlu di-SNAPSHOT saat submit: kalau daftar libur
 * berubah belakangan, jumlah hari pengajuan yang sudah masuk tidak ikut berubah.
 */
class WorkingDayCalculator
{
    public function countWorkingDays(Carbon $start, Carbon $end): float
    {
        if ($end->lt($start)) {
            return 0.0;
        }

        $holidays = $this->holidaySet($start, $end);
        $days = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }
            if (isset($holidays[$date->toDateString()])) {
                continue;
            }
            $days++;
        }

        return (float) $days;
    }

    /** @return array<string,bool> set tanggal libur (key = 'Y-m-d') untuk lookup O(1). */
    private function holidaySet(Carbon $start, Carbon $end): array
    {
        return Holiday::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->mapWithKeys(fn ($date) => [Carbon::parse($date)->toDateString() => true])
            ->all();
    }
}
