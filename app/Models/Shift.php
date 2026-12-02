<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'start_time',
    'end_time',
    'grace_in_minutes',
    'grace_out_minutes',
    'overtime_after_minutes',
])]
class Shift extends Model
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
            'grace_in_minutes' => 'integer',
            'grace_out_minutes' => 'integer',
            'overtime_after_minutes' => 'integer',
        ];
    }

    /**
     * Get the employees assigned to this shift.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
