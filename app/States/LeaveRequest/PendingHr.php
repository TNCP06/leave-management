<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class PendingHr extends LeaveRequestState
{
    public static string $name = 'pending_hr';

    public function label(): string
    {
        return 'Menunggu HR';
    }

    public function color(): string
    {
        return 'blue';
    }
}
