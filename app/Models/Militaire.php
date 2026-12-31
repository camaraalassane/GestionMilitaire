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
            // Gestion dédiée du personnel civil
            if (mb_strtolower((string) ($militaire->type_personnel ?? 'militaire')) === 'civil') {
                $militaire->type_personnel = 'civil';
                $militaire->grade_actuel = $militaire->grade_actuel ?: 'CIVIL';
                $militaire->categorie = 'Personnel Civil';
            } else {
                $militaire->type_personnel = 'militaire';
            }

            // Si le militaire est en activité mais que son âge limite de retraite est déjà dépassé,
            // on le bascule automatiquement en statut 'retraité'.
            if ($militaire->type_personnel !== 'civil' && $militaire->estEnActivite() && $militaire->estRetraiteDepassee()) {
                $militaire->statut = 'retraité';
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

        static::saved(function () {
            static::incrementCacheVersion();
        });

        static::deleted(function () {
            static::incrementCacheVersion();
        });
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

    // =========================================================
    // MÉTHODES RETRAITE
    // =========================================================

    public function calculerDateRetraite(): ?Carbon
    {
        if (!$this->date_naissance || !$this->grade_actuel) return null;
        
        $ageRetraite = Grade::getRetraiteForGrade($this->grade_actuel);

        if ($ageRetraite) {
            return Carbon::parse($this->date_naissance)->addYears($ageRetraite);
        }

        return null;
    }

    /**
     * Vérifie si le militaire a dépassé sa limite d'âge de départ à la retraite.
     * Pour les militaires en activité, la retraite n'intervient qu'au 31 décembre de l'année d'atteinte de la limite.
     * Par conséquent, seules les personnes dont l'année de retraite est strictement antérieure
     * à l'année courante (2025, 2024, 2023...) sont considérées comme dépassées.
     * Les personnes devant partir cette année restent actives jusqu'au 31/12 !
     */
    public function estRetraiteDepassee(): bool
    {
        $ageRetraite = Grade::getRetraiteForGrade($this->grade_actuel);
        if (!$ageRetraite || !$this->date_naissance) {
            return false;
        }

        $anneeRetraite = Carbon::parse($this->date_naissance)->year + $ageRetraite;
        $anneeCourante = Carbon::now()->year;

        // Strictement avant l'année courante (ex: <= 2025)
        return $anneeRetraite < $anneeCourante;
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
     * Statuts considérés comme en activité (propres DTTIA + détachés + stage + formation + mission).
     */
    public const STATUTS_ACTIFS = [
        'actif',
        'formation',
        'stage',
        'détaché',
        'detache',
        'en stage',
        'en mission',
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
            return $query->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) = ?", ['actif']);
        }

        if ($lower === 'détaché' || $lower === 'detache') {
            return $query->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('détaché', 'detache')");
        }

        if ($lower === 'stage') {
            return $query->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) IN ('stage', 'en stage')");
        }

        if ($lower === 'formation') {
            return $query->whereRaw("TRIM(LOWER(COALESCE(militaires.statut, ''))) = ?", ['formation']);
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
