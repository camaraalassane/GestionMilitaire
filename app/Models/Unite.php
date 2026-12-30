<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unite extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'propre_dttia' => 'Propre à la DTTIA',
        'detachement' => 'Structure de Détachement',
        'stage' => 'Stage',
        'formation' => 'École / Formation',
    ];

    protected $fillable = [
        'region_id',
        'nom',
        'code',
        'categorie',
        'tableau_spa',
        'type',
        'est_operationnelle',
    ];

    protected $casts = [
        'region_id' => 'integer',
        'est_operationnelle' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Militaire::incrementCacheVersion());
        static::deleted(fn () => Militaire::incrementCacheVersion());
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }
}
