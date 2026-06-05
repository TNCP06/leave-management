<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class PendingSupervisor extends LeaveRequestState
{
    public static string $name = 'pending_supervisor';

    public function label(): string
    {
        return 'Menunggu Supervisor';
    }

    public function color(): string
    {
        return 'amber';
    }
}
