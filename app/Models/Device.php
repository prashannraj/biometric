<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'serial_number',
    'device_name',
    'ip_address',
    'firmware_version',
    'push_version',
    'area_name',
    'last_heartbeat_at',
])]
class Device extends Model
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
            'last_heartbeat_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the device checked in within the last 120 seconds.
     */
    protected function isOnline(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->last_heartbeat_at !== null
                && $this->last_heartbeat_at->greaterThanOrEqualTo(now()->subSeconds(120))
        );
    }

    /**
     * Get the attendance logs captured by this device.
     */
    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'device_sn', 'serial_number');
    }

    /**
     * Get the commands queued for this device.
     */
    public function deviceCommands(): HasMany
    {
        return $this->hasMany(DeviceCommand::class, 'device_sn', 'serial_number');
    }
}
