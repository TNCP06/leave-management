<?php

declare(strict_types=1);

namespace App\Enums;

enum ApprovalAction: string
{
    case Submit = 'submit';
    case Approve = 'approve';
    case Reject = 'reject';
    case Cancel = 'cancel';
}
