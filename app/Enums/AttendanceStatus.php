<?php

declare(strict_types=1);

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'Present';
    case Late = 'Late';
    case Absent = 'Absent';
    case Leave = 'Leave';
    case Holiday = 'Holiday';
}
