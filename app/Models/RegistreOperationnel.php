<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistreOperationnel extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registres_operationnels';

    public const TYPE_DISPARU = 1;
    public const TYPE_BLESSE = 2;
    public const TYPE_DECEDE = 3;
    public const TYPE_DESERTION = 4;
    public const TYPE_CAPTIVITE = 5;

    public const TYPES_LIBELLES = [
        self::TYPE_DISPARU => 'Porté disparu',
        self::TYPE_BLESSE => 'Blessé de guerre',
        self::TYPE_DECEDE => 'Décédé',
        self::TYPE_DESERTION => 'Désertion',
        self::TYPE_CAPTIVITE => 'Captivité',
    ];

    protected $fillable = [
        'type_registre_code',
        'numero_ordre',
        'militaire_id',
        'matricule',
        'prenom',
        'nom',
        'grade',
        'date_naissance',
        'date_incorporation',
        'corps_ou_arme',
        'unite',
        'region',
        'operation',
        'service_commande',
        'date_engagement',
        'date_evenement',
        'date_avis_recherche',
        'circonstances',
        'lieu',
        'avis_medecin',
        'observations',
        'etat_precedent',
    ];

    protected $casts = [
        'type_registre_code' => 'integer',
        'numero_ordre' => 'integer',
        'date_naissance' => 'date',
        'date_incorporation' => 'date',
        'date_engagement' => 'date',
        'date_evenement' => 'date',
        'date_avis_recherche' => 'date',
        'etat_precedent' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (RegistreOperationnel $item) {
            if (empty($item->militaire_id) && !empty($item->matricule)) {
                $militaire = Militaire::where('matricule', trim($item->matricule))->first();
                if ($militaire) {
                    $item->militaire_id = $militaire->id;
                    $item->grade = $item->grade ?: $militaire->grade_actuel;
                    $item->date_naissance = $item->date_naissance ?: $militaire->date_naissance;
                    $item->date_incorporation = $item->date_incorporation ?: $militaire->date_entree_service;
                    $item->unite = $item->unite ?: $militaire->unite;
                    $item->region = $item->region ?: $militaire->region;
                }
            }
        });

        static::saved(fn () => Militaire::incrementCacheVersion());
        static::deleted(fn () => Militaire::incrementCacheVersion());
    }

    public function militaire(): BelongsTo
    {
        return $this->belongsTo(Militaire::class, 'militaire_id');
    }

    public function scopeDisparus($query)
    {
        return $query->where('type_registre_code', self::TYPE_DISPARU);
    }

    public function scopeBlesses($query)
    {
        return $query->where('type_registre_code', self::TYPE_BLESSE);
    }

    public function scopeDecedes($query)
    {
        return $query->where('type_registre_code', self::TYPE_DECEDE);
    }

    public function scopeDeserteurs($query)
    {
        return $query->where('type_registre_code', self::TYPE_DESERTION);
    }

    public function scopeCaptifs($query)
    {
        return $query->where('type_registre_code', self::TYPE_CAPTIVITE);
    }
}
