<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Militaire extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'matricule',
        'type_personnel',
        'numero_nina',
        'nom',
        'prenom',
        'photo',
        'date_naissance',
        'lieu_naissance',
        'date_entree_service',
        'grade_actuel',
        'grade_id',
        'categorie',
        'date_derniere_promotion',
        'specialite',
        'origine_formation',
        'position_actuelle',
        'unite',
        'region',
        'date_mutation',
        'fonction_passee',
        'fonction_actuelle',
        'telephone',
        'sexe',
        'groupe_sanguin',
        'taille',
        'status_sanitaire',
        'engagement_ops',
        'personne_a_contacter',
        'telephone_personne_contacter',
        'statut',
        'a_permis_conduire',
        'antecedent_judiciaire',
        'antecedent_disciplinaire',
        'decorations',
        'diplomes_academiques',
        'observations',
        'date_deces',
        'date_radiation',
        'circonstances_deces',
        'motif_radiation',
        'reference_decision',
        'unite_transfert',
        'motif_transfert',
    ];

    protected $appends = [
        'photo_url',
    ];

    protected $casts = [
        'date_naissance' => 'date',
        'date_entree_service' => 'date',
        'date_derniere_promotion' => 'date',
        'date_mutation' => 'date',
        'date_deces' => 'date',
        'date_radiation' => 'date',
        'a_permis_conduire' => 'boolean',
        'antecedent_judiciaire' => 'boolean',
        'antecedent_disciplinaire' => 'boolean',
    ];

    /**
     * Actions automatiques du modèle.
     */
    protected static function booted(): void
    {
        static::saving(function (Militaire $militaire) {
            $militaire->previousStatutBeforeSave = $militaire->exists ? (string) $militaire->getOriginal('statut') : null;
            $militaire->previousPosBeforeSave = $militaire->exists ? (string) $militaire->getOriginal('position_actuelle') : null;
            // Gestion dédiée du personnel civil
            if (mb_strtolower((string) ($militaire->type_personnel ?? 'militaire')) === 'civil') {
                $militaire->type_personnel = 'civil';
                $militaire->grade_actuel = $militaire->grade_actuel ?: 'CIVIL';
                $militaire->categorie = 'Personnel Civil';
            } else {
                $militaire->type_personnel = 'militaire';
            }

            // Normalisation : Détaché / Stage / Formation relèvent de la Position actuelle (Statut = actif, comme Gendarme)
            $statutLowerInit = mb_strtolower(trim((string) $militaire->statut));
            $posLowerInit = mb_strtolower(trim((string) $militaire->position_actuelle));
            $uniteLowerInit = mb_strtolower(trim((string) $militaire->unite));
            $posEstGenerique = $posLowerInit === '' || $posLowerInit === $uniteLowerInit || $posLowerInit === 'en activité';

            if (in_array($statutLowerInit, ['détaché', 'detache'], true)) {
                $militaire->statut = 'actif';
                if ($posEstGenerique) {
                    $militaire->position_actuelle = 'En détachement';
                }
            } elseif (in_array($statutLowerInit, ['stage', 'en stage'], true)) {
                $militaire->statut = 'actif';
                if ($posEstGenerique) {
                    $militaire->position_actuelle = 'En stage';
                }
            } elseif ($statutLowerInit === 'formation') {
                $militaire->statut = 'actif';
                if ($posEstGenerique) {
                    $militaire->position_actuelle = 'En formation';
                }
            }

            // Un otage / porté disparu reste maintenu actif au fichier (jamais basculé automatiquement en retraité)
            $posLowerInit = mb_strtolower(trim((string) $militaire->position_actuelle));
            $estOtageOuDisparu = $posLowerInit !== '' && (
                str_contains($posLowerInit, 'disparu')
                || (str_contains($posLowerInit, 'otage') && !str_contains($posLowerInit, 'ex-otage') && !str_contains($posLowerInit, 'ex otage'))
            );

            // Si le militaire est en activité mais que son âge limite de retraite est déjà dépassé,
            // on le bascule automatiquement en statut 'retraité'.
            if (!$estOtageOuDisparu && $militaire->type_personnel !== 'civil' && $militaire->estEnActivite() && $militaire->estRetraiteDepassee()) {
                $militaire->statut = 'retraité';
            }

            // Un militaire peut rester au statut 'actif' tout en ayant comme position 'En désertion', 'Procédure en cours',
            // 'Porté disparu', 'En détachement', etc. On ne force jamais le changement de statut depuis position_actuelle.
            $statutLower = mb_strtolower(trim((string) $militaire->statut));
            $posLower = mb_strtolower(trim((string) $militaire->position_actuelle));
            $posRemplacable = $posLower === '' || $posLower === $uniteLowerInit || $posLower === 'en activité';

            if (in_array($statutLower, ['déserteur', 'deserteur'], true)) {
                $militaire->statut = 'déserteur';
                if ($militaire->isDirty('statut') && $posRemplacable) {
                    $militaire->position_actuelle = 'En désertion';
                }
            } elseif (in_array($statutLower, ['procédure en cours', 'procedure en cours'], true)) {
                $militaire->statut = 'procédure en cours';
                if ($militaire->isDirty('statut') && $posRemplacable) {
                    $militaire->position_actuelle = 'Procédure en cours';
                }
            } else {
                $origStatutLower = mb_strtolower(trim((string) $militaire->getOriginal('statut')));
                if (in_array($origStatutLower, ['déserteur', 'deserteur', 'procédure en cours', 'procedure en cours'], true)
                    && $militaire->estEnActivite()
                    && !$militaire->isDirty('position_actuelle')
                    && in_array($posLower, ['en désertion', 'en desertion', 'procédure en cours', 'procedure en cours'], true)
                ) {
                    $militaire->position_actuelle = 'En activité';
                }
            }

            // Synchronisation grade_id <-> grade_actuel <-> catégorie
            if ($militaire->type_personnel === 'civil') {
                $militaire->grade_id = null;
            } elseif ($militaire->grade_id && (!$militaire->grade_actuel || $militaire->isDirty('grade_id'))) {
                $grade = Grade::find($militaire->grade_id);
                if ($grade) {
                    $militaire->grade_actuel = $grade->nom_grade;
                    if (empty($militaire->categorie)) {
                        $militaire->categorie = $grade->categorie_statutaire;
                    }
                }
            } elseif (!empty($militaire->grade_actuel)) {
                $grade = Grade::where('nom_grade', $militaire->grade_actuel)
                    ->orWhere('code_grade', $militaire->grade_actuel)
                    ->first();
                if ($grade) {
                    $militaire->grade_id = $grade->id;
                    if (empty($militaire->categorie)) {
                        $militaire->categorie = $grade->categorie_statutaire;
                    }
                } else {
                    if (empty($militaire->categorie)) {
                        $militaire->categorie = Grade::determinerCategorie($militaire->grade_actuel);
                    }
                }
            }
        });

        static::saved(function (Militaire $militaire) {
            if (!self::$pauseRegistreSync) {
                $militaire->synchroniserRegistresOperationnels();
            }
            static::incrementCacheVersion();
        });

        static::deleted(function () {
            static::incrementCacheVersion();
        });
    }

    private static bool $pauseRegistreSync = false;
    private ?string $previousStatutBeforeSave = null;
    private ?string $previousPosBeforeSave = null;

    public static function withoutRegistreSync(callable $callback): mixed
    {
        $prev = self::$pauseRegistreSync;
        self::$pauseRegistreSync = true;
        try {
            return $callback();
        } finally {
            self::$pauseRegistreSync = $prev;
        }
    }

    /**
     * Synchronise automatiquement la fiche militaire avec les registres opérationnels SPA
     * (Déserteurs, Décédés, Portés disparus, Captivité), sur le modèle Gendarme.
     */
    private function synchroniserRegistresOperationnels(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('registres_operationnels')) {
            return;
        }

        $statutLower = mb_strtolower(trim((string) $this->statut));
        $posLower = mb_strtolower(trim((string) $this->position_actuelle));
        $origStatutLower = mb_strtolower(trim((string) $this->previousStatutBeforeSave));
        $origPosLower = mb_strtolower(trim((string) $this->previousPosBeforeSave));

        $payloadBase = [
            'militaire_id' => $this->id,
            'matricule' => $this->matricule,
            'prenom' => $this->prenom,
            'nom' => $this->nom,
            'grade' => $this->grade_actuel,
            'date_naissance' => $this->date_naissance,
            'date_incorporation' => $this->date_entree_service,
            'unite' => $this->unite,
            'region' => $this->region,
        ];

        $upsertType = function (int $typeCode, array $extra = []) use ($payloadBase) {
            $reg = RegistreOperationnel::where('type_registre_code', $typeCode)
                ->where(function ($q) {
                    $q->where('militaire_id', $this->id)
                      ->orWhere('matricule', $this->matricule);
                })
                ->first();

            if ($reg) {
                $reg->fill(array_merge($payloadBase, $extra))->saveQuietly();
                return;
            }

            $maxOrdre = (int) RegistreOperationnel::where('type_registre_code', $typeCode)->max('numero_ordre');
            RegistreOperationnel::create(array_merge($payloadBase, $extra, [
                'type_registre_code' => $typeCode,
                'numero_ordre' => $maxOrdre + 1,
            ]));
        };

        $estDeserteur = in_array($statutLower, ['déserteur', 'deserteur'], true)
            || ((str_contains($posLower, 'désert') || str_contains($posLower, 'desert')) && !preg_match('/r[eéè]int[eéè]gr/iu', $posLower));
        $wasDeserteur = in_array($origStatutLower, ['déserteur', 'deserteur'], true)
            || ((str_contains($origPosLower, 'désert') || str_contains($origPosLower, 'desert')) && !preg_match('/r[eéè]int[eéè]gr/iu', $origPosLower));

        if ($estDeserteur) {
            $upsertType(RegistreOperationnel::TYPE_DESERTION, [
                'circonstances' => $this->motif_radiation ?: ($this->observations ?: 'Déserteur'),
            ]);
        } elseif (($this->wasChanged('statut') || $this->wasChanged('position_actuelle')) && $wasDeserteur) {
            RegistreOperationnel::where('militaire_id', $this->id)
                ->where('type_registre_code', RegistreOperationnel::TYPE_DESERTION)
                ->delete();
        }

        if (in_array($statutLower, ['décédé', 'decede'], true)) {
            $upsertType(RegistreOperationnel::TYPE_DECEDE, [
                'date_evenement' => $this->date_deces,
                'circonstances' => $this->circonstances_deces ?: $this->observations,
            ]);
        }

        if (in_array($posLower, ['porté disparu', 'porte disparu'], true)) {
            $upsertType(RegistreOperationnel::TYPE_DISPARU, [
                'circonstances' => $this->observations,
            ]);
        }

        if (str_contains($posLower, 'otage') && !str_contains($posLower, 'ex-otage') && !str_contains($posLower, 'ex otage')) {
            $upsertType(RegistreOperationnel::TYPE_CAPTIVITE, [
                'circonstances' => $this->observations,
            ]);
        }
    }

    /**
     * NumǸro de version global du cache pour invalidation atomique en O(1).
     */
    public static function getCacheVersion(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::get('militaires:cache_v', 1);
    }

    /** Profondeur de « pause » de l'invalidation (imports en masse). */
    private static int $pauseInvalidation = 0;
    private static bool $invalidationEnAttente = false;

    /**
     * Exécute $callback en regroupant l'invalidation du cache : une seule incrémentation à la fin
     * au lieu d'une par fiche enregistrée (un import de 1 000 lignes faisait 1 000 écritures de cache).
     */
    public static function withoutCacheInvalidation(callable $callback): mixed
    {
        self::$pauseInvalidation++;
        try {
            return $callback();
        } finally {
            self::$pauseInvalidation--;
            if (self::$pauseInvalidation === 0 && self::$invalidationEnAttente) {
                self::$invalidationEnAttente = false;
                static::incrementCacheVersion();
            }
        }
    }

    /**
     * IncrǸmente la version de cache et purge les clǸs directes critiques.
     */
    public static function incrementCacheVersion(): void
    {
        if (self::$pauseInvalidation > 0) {
            self::$invalidationEnAttente = true;

            return;
        }

        \App\Support\SpaReferentiel::oublier();

        if (!\Illuminate\Support\Facades\Cache::has('militaires:cache_v')) {
            \Illuminate\Support\Facades\Cache::forever('militaires:cache_v', 2);
        } else {
            \Illuminate\Support\Facades\Cache::increment('militaires:cache_v');
        }

        // Purge explicite des clés directes non versionnées
        \Illuminate\Support\Facades\Cache::forget('alertes:non_vues_count');
        \Illuminate\Support\Facades\Cache::forget('alertes:non_vues_count_gendarme');
        \Illuminate\Support\Facades\Cache::forget('grades_edit_cached');
        \Illuminate\Support\Facades\Cache::forget('certificats_edit_cached');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if ($this->photo) {
            if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
                return $this->photo;
            }
            return asset('storage/' . $this->photo);
        }
        return null;
    }

    // =========================================================
    // RELATIONS
    // =========================================================

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    /**
     * Relation Many-to-Many avec Certificat
     * Table pivot : certificat_militaire
     */
    public function certificats(): BelongsToMany
    {
        return $this->belongsToMany(Certificat::class, 'certificat_militaire')
                    ->withPivot('id', 'date_obtention')
                    ->withTimestamps();
    }

    public function contrats(): HasMany
    {
        return $this->hasMany(Contrat::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class)->orderBy('date_mutation', 'desc')->orderBy('id', 'desc');
    }

    public function contratActif(): HasOne
    {
        return $this->hasOne(Contrat::class)->where('statut', 'actif')->latest('date_debut');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function avancements(): HasMany
    {
        return $this->hasMany(Avancement::class);
    }

    // =========================================================
    // MÉTHODES D'ANCIENNETÉ
    // =========================================================

    private static ?Carbon $cachedDateReference = null;

    private static function getDateReference(): Carbon
    {
        if (self::$cachedDateReference === null) {
            $currentYear = Carbon::now()->year;
            self::$cachedDateReference = Carbon::create($currentYear, 12, 31, 23, 59, 59);
        }
        return self::$cachedDateReference;
    }

    public function getAgeAttribute(): int
    {
        if (!$this->date_naissance) return 0;
        return $this->date_naissance instanceof Carbon 
            ? $this->date_naissance->age 
            : Carbon::parse($this->date_naissance)->age;
    }

    public function getAncienneteAttribute(): int
    {
        if (!$this->date_entree_service) return 0;
        $dateReference = self::getDateReference();
        $dateEntree = $this->date_entree_service instanceof Carbon 
            ? $this->date_entree_service 
            : Carbon::parse($this->date_entree_service);
        return (int) $dateEntree->diffInYears($dateReference);
    }

    public function getAncienneteGradeAttribute(): int
    {
        $dateReference = self::getDateReference();

        if ($this->date_derniere_promotion) {
            $datePromo = $this->date_derniere_promotion instanceof Carbon 
                ? $this->date_derniere_promotion 
                : Carbon::parse($this->date_derniere_promotion);
            return (int) $datePromo->diffInYears($dateReference);
        }
        return $this->getAncienneteAttribute();
    }

    public function getAncienneteDetailleeAttribute(): string
    {
        if (!$this->date_entree_service) {
            return '';
        }

        $dateReference = self::getDateReference();
        $diff = Carbon::parse($this->date_entree_service)->diff($dateReference);
        $years = $diff->y;
        $months = $diff->m;

        return $years . ' ans ' . ($months > 0 ? $months . ' mois' : '');
    }

    public function getAncienneteGradeDetailleeAttribute(): string
    {
        $dateReference = self::getDateReference();

        if ($this->date_derniere_promotion) {
            $diff = Carbon::parse($this->date_derniere_promotion)->diff($dateReference);
            $years = $diff->y;
            $months = $diff->m;
            return $years . ' ans ' . ($months > 0 ? $months . ' mois' : '');
        }

        return $this->getAncienneteDetailleeAttribute();
    }

    /**
     * Formate une durée d'ancienneté lisible jusqu'à la date du jour (y compris en mois/jours si < 1 an).
     */
    public static function formatDureeAnciennete($date, ?Carbon $reference = null): ?string
    {
        if (!$date) {
            return null;
        }

        $start = ($date instanceof Carbon ? $date->copy() : Carbon::parse($date))->startOfDay();
        $end = ($reference ?? Carbon::now())->copy()->startOfDay();

        if ($start->greaterThan($end)) {
            return '0 mois';
        }

        $diff = $start->diff($end);
        $years = (int) $diff->y;
        $months = (int) $diff->m;
        $days = (int) $diff->d;

        if ($years > 0) {
            $label = $years . ' ' . ($years > 1 ? 'ans' : 'an');
            if ($months > 0) {
                $label .= ' ' . $months . ' mois';
            }

            return $label;
        }

        if ($months > 0) {
            return $months . ' mois';
        }

        if ($days > 0) {
            return $days . ' ' . ($days > 1 ? 'jours' : 'jour');
        }

        return '0 mois';
    }

    public function getAncienneteServiceLabelAttribute(): ?string
    {
        return self::formatDureeAnciennete($this->date_entree_service);
    }

    public function getAncienneteGradeLabelAttribute(): ?string
    {
        return self::formatDureeAnciennete($this->date_derniere_promotion ?? $this->date_entree_service);
    }

    // =========================================================
    // MÉTHODES RETRAITE
    // =========================================================

    public static function calculerAnneeRetraitePour(mixed $dateNaissance, ?string $gradeActuel, ?int $ageRetraite = null): ?int
    {
        if (!$dateNaissance || !$gradeActuel) {
            return null;
        }

        $ageRetraite ??= Grade::getRetraiteForGrade($gradeActuel);
        if (!$ageRetraite) {
            return null;
        }

        $raw = $dateNaissance instanceof Carbon ? $dateNaissance->format('Y-m-d') : (string) $dateNaissance;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            $annee = (int) $m[1] + (int) $ageRetraite;
            return ((int) $m[2] === 12 && (int) $m[3] === 31) ? $annee + 1 : $annee;
        }

        $date = Carbon::parse($dateNaissance)->addYears((int) $ageRetraite);
        if ($date->month === 12 && $date->day === 31) {
            $date->addDay();
        }

        return (int) $date->year;
    }

    public function calculerDateRetraite(): ?Carbon
    {
        if (!$this->date_naissance || !$this->grade_actuel) return null;
        
        $ageRetraite = Grade::getRetraiteForGrade($this->grade_actuel);

        if ($ageRetraite) {
            $dateRetraite = Carbon::parse($this->date_naissance)->addYears($ageRetraite);
            // Les militaires atteignant la limite d'âge au 31 décembre partent le 1er janvier de l'année suivante
            if ($dateRetraite->month === 12 && $dateRetraite->day === 31) {
                $dateRetraite->addDay();
            }
            return $dateRetraite;
        }

        return null;
    }

    /**
     * Vérifie si le militaire a dépassé sa limite d'âge de départ à la retraite.
     * Pour les militaires en activité, la retraite n'intervient qu'au 31 décembre de l'année d'atteinte de la limite.
     * Si la limite tombe exactement un 31 décembre (naissance 31/12), le départ effectif a lieu le 01/01 suivant.
     */
    public function estRetraiteDepassee(): bool
    {
        $dateRetraite = $this->calculerDateRetraite();
        if (!$dateRetraite) {
            return false;
        }

        $today = Carbon::today();
        $dob = Carbon::parse($this->date_naissance);

        if ($dob->month === 12 && $dob->day === 31) {
            return $dateRetraite->lte($today);
        }

        return $dateRetraite->year < $today->year;
    }

    /**
     * Vérifie si le militaire est éligible au départ à la retraite dans les 6 mois à venir.
     */
    public function estEligibleRetraite(): bool
    {
        $dateRetraite = $this->calculerDateRetraite();
        if ($dateRetraite) {
            $now = Carbon::now();
            return $dateRetraite->isFuture() && $now->diffInMonths($dateRetraite) <= 6;
        }
        return false;
    }

    // =========================================================
    // MÉTHODES DE VÉRIFICATION
    // =========================================================

    public function aAncienneteGradeMin(int $annees): bool
    {
        $dateReference = self::getDateReference();

        if (!$this->date_derniere_promotion) {
            return false;
        }

        $datePromotion = Carbon::parse($this->date_derniere_promotion);
        $ageEnAnnees = $datePromotion->diffInYears($dateReference);

        $moisJourPromotion = $datePromotion->format('m-d');
        $moisJourReference = $dateReference->format('m-d');

        if ($moisJourPromotion > $moisJourReference) {
            $ageEnAnnees--;
        }

        return $ageEnAnnees >= $annees;
    }

    public function aAncienneteMin(int $annees): bool
    {
        $dateReference = self::getDateReference();
        $dateEntree = Carbon::parse($this->date_entree_service);
        $ageEnAnnees = $dateEntree->diffInYears($dateReference);

        $moisJourEntree = $dateEntree->format('m-d');
        $moisJourReference = $dateReference->format('m-d');

        if ($moisJourEntree > $moisJourReference) {
            $ageEnAnnees--;
        }

        return $ageEnAnnees >= $annees;
    }

    public function aCinqAnsService(): bool
    {
        if (!$this->date_entree_service) {
            return false;
        }

        $dateEntree = Carbon::parse($this->date_entree_service);
        $serviceYears = $dateEntree->diffInYears(now());

        return $serviceYears >= 5;
    }

    public function getContratActifAttribute(): ?Contrat
    {
        // Cet accesseur porte le même nom que la relation contratActif() et passe avant elle :
        // sans ce test, le chargement groupé (with('contratActif')) était ignoré et chaque
        // accès relançait une requête (2 276 requêtes pour la page des éligibilités).
        if (!$this->relationLoaded('contratActif')) {
            $this->setRelation('contratActif', $this->contratActif()->first());
        }

        return $this->getRelation('contratActif');
    }

    /**
     * Statuts considérés comme en activité (y compris déserteurs et procédures en cours, hors retraités/radiés/décédés).
     */
    public const STATUTS_ACTIFS = [
        'actif',
        'formation',
        'stage',
        'détaché',
        'detache',
        'en stage',
        'en mission',
        'déserteur',
        'deserteur',
        'procédure en cours',
        'procedure en cours',
    ];

    /**
     * Vérifie si le militaire est en activité (actif, détaché, stage, formation, mission).
     */
    public function estEnActivite(): bool
    {
        return in_array(mb_strtolower(trim((string) $this->statut)), self::STATUTS_ACTIFS, true);
    }

    /**
     * Scope pour filtrer les militaires en activité (propres DTTIA + détachés + stage + formation).
     */
    public function scopeEnActivite($query)
    {
        $placeholders = implode(', ', array_fill(0, count(self::STATUTS_ACTIFS), '?'));
        return $query->whereRaw(
            "TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ({$placeholders})",
            self::STATUTS_ACTIFS
        );
    }

    /**
     * Filtre par recherche textuelle (nom complet, nom, prénom, matricule, NINA ou ID).
     */
    public function scopeSearch($query, ?string $search)
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $normalized = preg_replace('/\s+/u', ' ', trim($search));
        $terms = array_values(array_filter(explode(' ', $normalized), fn ($t) => trim($t) !== ''));

        if (empty($terms)) {
            return $query;
        }

        return $query->where(function ($q) use ($normalized, $terms) {
            $hasIdCondition = false;
            if (ctype_digit($normalized) && strlen($normalized) <= 10 && (int) $normalized <= 2147483647) {
                $q->where('militaires.id', (int) $normalized)
                  ->orWhere('militaires.matricule', $normalized);
                $hasIdCondition = true;
            }

            $matchAllTerms = function ($tous) use ($terms) {
                foreach ($terms as $term) {
                    $t = mb_strtolower(trim($term));
                    $like = "%{$t}%";
                    $tous->where(function ($subQ) use ($like) {
                        $subQ->whereRaw('LOWER(militaires.nom) LIKE ?', [$like])
                             ->orWhereRaw('LOWER(militaires.prenom) LIKE ?', [$like])
                             ->orWhereRaw('LOWER(militaires.matricule) LIKE ?', [$like])
                             ->orWhereRaw('LOWER(militaires.numero_nina) LIKE ?', [$like]);
                    });
                }
            };

            if ($hasIdCondition) {
                $q->orWhere($matchAllTerms);
            } else {
                $q->where($matchAllTerms);
            }
        });
    }

    /**
     * Filtre par grade (ID, nom de grade ou code de grade).
     */
    public function scopeFilterGrade($query, mixed $gradeVal)
    {
        if ($gradeVal === null || $gradeVal === '' || $gradeVal === 'null') {
            return $query;
        }

        $gradeObj = is_numeric($gradeVal)
            ? Grade::find((int) $gradeVal)
            : Grade::whereRaw('TRIM(LOWER(nom_grade)) = ?', [mb_strtolower(trim((string) $gradeVal))])
                ->orWhereRaw('TRIM(LOWER(code_grade)) = ?', [mb_strtolower(trim((string) $gradeVal))])
                ->first();

        $nomGrade = $gradeObj ? trim($gradeObj->nom_grade) : (is_numeric($gradeVal) ? null : trim((string) $gradeVal));
        $codeGrade = $gradeObj?->code_grade ? trim($gradeObj->code_grade) : null;
        $gradeId = $gradeObj ? $gradeObj->id : (is_numeric($gradeVal) ? (int) $gradeVal : null);

        return $query->where(function ($q) use ($gradeId, $nomGrade, $codeGrade) {
            $hasCondition = false;
            if ($gradeId) {
                $q->where('militaires.grade_id', $gradeId);
                $hasCondition = true;
            }
            if ($nomGrade) {
                $method = $hasCondition ? 'orWhereRaw' : 'whereRaw';
                $q->$method('TRIM(LOWER(militaires.grade_actuel)) = ?', [mb_strtolower($nomGrade)]);
                $q->orWhereRaw("REPLACE(REPLACE(TRIM(LOWER(militaires.grade_actuel)), '\r', ''), '\n', '') = ?", [mb_strtolower($nomGrade)]);
                $hasCondition = true;
            }
            if ($codeGrade) {
                $method = $hasCondition ? 'orWhereRaw' : 'whereRaw';
                $q->$method('TRIM(LOWER(militaires.grade_actuel)) = ?', [mb_strtolower($codeGrade)]);
            }
        });
    }

    /**
     * Filtre par statut ou cohorte de retraite.
     */
    public function scopeFilterStatut($query, ?string $statutFilter, array $idsN = [], array $idsN1 = [])
    {
        if ($statutFilter === null || $statutFilter === '' || $statutFilter === 'all') {
            return $query;
        }

        if ($statutFilter === 'retraites_n') {
            return empty($idsN)
                ? $query->whereRaw('1 = 0')
                : $query->whereIntegerInRaw('militaires.id', array_map('intval', $idsN));
        }

        if ($statutFilter === 'retraites_n1') {
            return empty($idsN1)
                ? $query->whereRaw('1 = 0')
                : $query->whereIntegerInRaw('militaires.id', array_map('intval', $idsN1));
        }

        $lower = mb_strtolower(trim($statutFilter));

        if ($lower === 'actif') {
            return $query->enActivite();
        }

        if ($lower === 'propres_dttia' || $lower === 'actif_strict') {
            return $query->enActivite()
                ->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) NOT IN ('détaché', 'detache', 'stage', 'en stage', 'formation', 'déserteur', 'deserteur', 'procédure en cours', 'procedure en cours')")
                ->whereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) NOT IN ('en détachement', 'en detachement', 'détaché', 'detache', 'en stage', 'stage', 'en formation', 'formation', 'en désertion', 'en desertion', 'procédure en cours', 'procedure en cours')");
        }

        if ($lower === 'détaché' || $lower === 'detache') {
            return $query->enActivite()->where(function ($q) {
                $q->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('détaché', 'detache')")
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) IN ('en détachement', 'en detachement', 'détaché', 'detache')");
            });
        }

        if ($lower === 'stage') {
            return $query->enActivite()->where(function ($q) {
                $q->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('stage', 'en stage')")
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) IN ('stage', 'en stage')");
            });
        }

        if ($lower === 'formation') {
            return $query->enActivite()->where(function ($q) {
                $q->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) = ?", ['formation'])
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) IN ('formation', 'en formation')");
            });
        }

        if (in_array($lower, ['déserteur', 'deserteur'], true)) {
            return $query->where(function ($q) {
                $q->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('déserteur', 'deserteur')")
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) LIKE '%désert%'")
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) LIKE '%desert%'");
            });
        }

        if (in_array($lower, ['procédure en cours', 'procedure en cours'], true)) {
            return $query->where(function ($q) {
                $q->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('procédure en cours', 'procedure en cours')")
                  ->orWhereRaw("TRIM(LOWER(COALESCE(militaires.position_actuelle, ''))) IN ('procédure en cours', 'procedure en cours')");
            });
        }

        if (str_starts_with($lower, 'retrait')) {
            return $query->whereRaw('TRIM(LOWER(militaires.statut)) LIKE ?', ['retrait%']);
        }

        if (str_starts_with($lower, 'déc') || str_starts_with($lower, 'dec')) {
            return $query->whereRaw('TRIM(LOWER(militaires.statut)) LIKE ?', ['d%c%d%']);
        }

        if (str_starts_with($lower, 'radi')) {
            return $query->whereRaw('TRIM(LOWER(militaires.statut)) LIKE ?', ['radi%']);
        }

        return $query->whereRaw('TRIM(LOWER(militaires.statut)) = ?', [$lower]);
    }
}
