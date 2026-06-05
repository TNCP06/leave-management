<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class Rejected extends LeaveRequestState
{
    public static string $name = 'rejected';

    public function label(): string
    {
        return 'Ditolak';
    }

    public function color(): string
    {
        return 'red';
    }

    public function isTerminal(): bool
    {
        return true;
    }
}
