<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'code',
        'type',
        'description',
        'est_active',
    ];

    protected $casts = [
        'est_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Militaire::incrementCacheVersion());
        static::deleted(fn () => Militaire::incrementCacheVersion());
    }
}
