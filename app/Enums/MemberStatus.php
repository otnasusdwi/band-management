<?php

namespace App\Enums;

enum MemberStatus: string
{
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Rejected = 'rejected';
    case Deactivated = 'deactivated';
}
