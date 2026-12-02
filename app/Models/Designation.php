<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'level'])]
class Designation extends Model
{
    use HasFactory;

    /**
     * Get the employees holding this designation/post.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
