<?php

namespace App\Enums;

enum MemberRole: string
{
    case Manager = 'manager';
    case Personnel = 'personnel';
    case Finance = 'finance';
}
