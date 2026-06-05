<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

class NotCurrentApproverException extends LeaveDomainException
{
    public function status(): int
    {
        return 403;
    }

    public static function make(): self
    {
        return new self('Anda bukan approver yang berwenang untuk pengajuan ini saat ini.');
    }
}
