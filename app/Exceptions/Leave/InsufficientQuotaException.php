<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

class InsufficientQuotaException extends LeaveDomainException
{
    public static function for(float $requested, float $remaining): self
    {
        return new self(sprintf(
            'Kuota tidak mencukupi. Diminta %.1f hari, sisa %.1f hari.',
            $requested,
            $remaining
        ));
    }
}
