<?php

declare(strict_types=1);

namespace App\Enums;

enum DeviceCommandStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Executed = 'executed';
    case Failed = 'failed';
}
