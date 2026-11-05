<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    use HasFactory;

    /**
     * Les attributs qui sont assignables en masse.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nom_grade',
        'code_grade',
        'type_grade',
        'ordre',
        'retraite_obligatoire',
    ];

    /**
     * Les attributs qui doivent être convertis (castés).
     *
     * @var array<string, string>
     */
    protected $casts = [
        'ordre' => 'integer',
        'retraite_obligatoire' => 'integer',
    ];

    /**
     * Cache statique en mémoire pour éviter les requêtes répétitives N+1
     */
    protected static ?array $retraiteCache = null;
    protected static ?\Illuminate\Database\Eloquent\Collection $allGradesCache = null;

    public static function clearCache(): void
    {
        self::$retraiteCache = null;
        self::$allGradesCache = null;
    }

    protected static function booted(): void
    {
        static::saved(fn() => self::clearCache());
        static::deleted(fn() => self::clearCache());
    }

    public static function getRetraiteForGrade(?string $nomGrade): ?int
    {
        if (!$nomGrade) return null;
        if (self::$retraiteCache === null) {
            self::$retraiteCache = self::pluck('retraite_obligatoire', 'nom_grade')->toArray();
        }
        if (!isset(self::$retraiteCache[$nomGrade])) {
            $val = self::where('nom_grade', $nomGrade)->value('retraite_obligatoire');
            if ($val !== null) {
                self::$retraiteCache[$nomGrade] = (int)$val;
                return (int)$val;
            }
        }
        return self::$retraiteCache[$nomGrade] ?? null;
    }

    public static function getAllCached()
    {
        if (self::$allGradesCache === null) {
            self::$allGradesCache = self::orderBy('ordre')->get();
        }
        return self::$allGradesCache;
    }

    /**
     * Obtenir les militaires associés à ce grade.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function militaires(): HasMany
    {
        return $this->hasMany(Militaire::class, 'grade_actuel', 'nom_grade');
    }
}