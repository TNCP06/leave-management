<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

class OverlappingLeaveException extends LeaveDomainException
{
    public static function make(): self
    {
        return new self('Tanggal cuti tumpang-tindih dengan pengajuan lain yang masih aktif/disetujui.');
    }
}
