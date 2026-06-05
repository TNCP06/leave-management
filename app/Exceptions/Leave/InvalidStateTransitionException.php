<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

class InvalidStateTransitionException extends LeaveDomainException
{
    public function status(): int
    {
        return 409; // Conflict — state sudah berubah / aksi tidak valid dari state ini
    }

    public static function from(string $current, string $action): self
    {
        return new self(sprintf(
            "Aksi '%s' tidak valid dari status '%s'.",
            $action,
            $current
        ));
    }
}
