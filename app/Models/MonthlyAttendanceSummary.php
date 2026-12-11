<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'bs_year',
    'bs_month',
    'present_days',
    'late_days',
    'absent_days',
    'leave_days',
    'late_minutes',
    'overtime_minutes',
    'worked_minutes',
])]
class MonthlyAttendanceSummary extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'bs_year' => 'integer',
            'bs_month' => 'integer',
            'present_days' => 'integer',
            'late_days' => 'integer',
            'absent_days' => 'integer',
            'leave_days' => 'integer',
            'late_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'worked_minutes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
