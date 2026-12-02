<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable([
    'office_name',
    'address',
    'phone',
    'email',
    'logo_path',
])]
class OfficeSetting extends Model
{
    use HasFactory;

    /**
     * Retrieve the active office profile or a default instance when unseeded.
     */
    public static function current(): self
    {
        try {
            if (Schema::hasTable('office_settings')) {
                $existing = self::query()->first();
                if ($existing !== null) {
                    return $existing;
                }
            }
        } catch (Throwable) {
            // Fallback gracefully during CLI bootstrap or pre-migration runs.
        }

        return new self([
            'office_name' => config('app.name', 'BioTime Pro Cloud'),
            'address' => 'Janakpur, Nepal',
            'phone' => null,
            'email' => null,
        ]);
    }
}
