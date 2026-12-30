<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'description',
        'ordre',
    ];

    protected $casts = [
        'ordre' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Militaire::incrementCacheVersion());
        static::deleted(fn () => Militaire::incrementCacheVersion());
    }

    public function unites(): HasMany
    {
        return $this->hasMany(Unite::class, 'region_id');
    }
}
