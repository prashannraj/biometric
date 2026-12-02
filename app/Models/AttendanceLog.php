<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'device_sn',
    'emp_pin',
    'punch_time',
    'punch_state',
    'verify_mode',
    'work_code',
])]
class AttendanceLog extends Model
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
            'punch_time' => 'datetime',
            'punch_state' => 'integer',
            'verify_mode' => 'integer',
        ];
    }

    /**
     * Get the device that recorded this log.
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_sn', 'serial_number');
    }

    /**
     * Get the employee associated with this log.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'emp_pin', 'emp_pin');
    }
}
