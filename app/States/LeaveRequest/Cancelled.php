<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class Cancelled extends LeaveRequestState
{
    public static string $name = 'cancelled';

    public function label(): string
    {
        return 'Dibatalkan';
    }

    public function color(): string
    {
        return 'gray';
    }

    public function isTerminal(): bool
    {
        return true;
    }
}
