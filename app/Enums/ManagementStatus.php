<?php

namespace App\Enums;

enum ManagementStatus: string
{
    case PendingVerification = 'pending_verification';
    case Active = 'active';
    case Suspended = 'suspended';
}
