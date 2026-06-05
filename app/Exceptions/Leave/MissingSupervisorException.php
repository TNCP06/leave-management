<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

class MissingSupervisorException extends LeaveDomainException
{
    public static function make(): self
    {
        return new self('Anda belum memiliki supervisor terdaftar. Hubungi HR sebelum mengajukan cuti.');
    }
}
