<?php

declare(strict_types=1);

namespace App\States\LeaveRequest;

class Draft extends LeaveRequestState
{
    public static string $name = 'draft';

    public function label(): string
    {
        return 'Draft';
    }

    public function color(): string
    {
        return 'gray';
    }
}
