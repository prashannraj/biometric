<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeviceCommandStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'device_sn',
    'command_string',
    'status',
    'return_code',
    'sent_at',
    'executed_at',
])]
class DeviceCommand extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeviceCommandStatus::class,
            'return_code' => 'integer',
            'sent_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    /**
     * Get the device targeted by this command.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_sn', 'serial_number');
    }
}
