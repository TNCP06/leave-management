<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class Approved extends LeaveRequestState
{
    public static string $name = 'approved';

    public function label(): string
    {
        return 'Disetujui';
    }

    public function color(): string
    {
        return 'green';
    }

    public function isTerminal(): bool
    {
        return true;
    }
}
