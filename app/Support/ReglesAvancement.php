<?php

namespace App\Support;

use Carbon\Carbon;

class ReglesAvancement
{
    public const GRADES_AVEC_REGLE_PROMOTION = [
        'Sous-lieutenant',
        'Lieutenant',
        'Commissaire',
        'Capitaine',
        'Commandant',
        'Lieutenant-colonel',
        'Colonel',
        'Soldat 2',
        'Soldat 1',
        'Sapeur 1ère classe',
        'Caporal',
        'Sergent',
        'Sergent-Chef',
        'Adjudant',
        'Adjudant-Chef',
        'Adjudant-chef',
        'Adjudant-Chef major',
        'Adjudant-chef major',
        'Adjudant-Chef Major',
        'Major',
    ];

    private const CERTS_CAT1_OU_SUP = ['CAT1', 'CAT2', 'CIA', 'BA1', 'BA2'];
    private const CERTS_CAT2_OU_SUP = ['CAT2', 'CIA', 'BA1', 'BA2'];
    private const CERTS_CIA_OU_SUP  = ['CIA', 'BA1', 'BA2'];
    private const CERTS_BA1_OU_SUP  = ['BA1', 'BA2'];
    private const CERTS_BA2_OU_SUP  = ['BA2'];

    private const CERTS_APLI_OU_SUP         = ['APLI', 'CFCU', 'CEM', 'EEM', 'CERT_EM', 'CSEM', 'ECOLE_GUERRE'];
    private const CERTS_CFCU_OU_SUP         = ['CFCU', 'CEM', 'EEM', 'CERT_EM', 'CSEM', 'ECOLE_GUERRE'];
    private const CERTS_CEM_OU_SUP          = ['CEM', 'EEM', 'CERT_EM', 'CSEM', 'ECOLE_GUERRE'];
    private const CERTS_CERT_EM_OU_SUP      = ['CERT_EM', 'CSEM', 'ECOLE_GUERRE'];
    private const CERTS_ECOLE_GUERRE_OU_SUP = ['ECOLE_GUERRE'];

    public static function normaliserGrade(?string $grade): string
    {
        $g = trim((string) $grade);
        return match (mb_strtolower($g)) {
            'sapeur 1ère classe', 'sapeur 1ere classe' => 'Soldat 1',
            'commissaire' => 'Lieutenant',
            'adjudant-chef' => 'Adjudant-Chef',
            'adjudant-chef major', 'major' => 'Adjudant-Chef major',
            default => $g,
        };
    }

    /**
     * Évalue l'éligibilité d'un militaire à une promotion à la date de référence.
     *
     * @param  array<int, string>  $certs  Codes niveau_certificat détenus
     * @return array{grade_cible: string, date_anciennete: ?Carbon, detail: string}|null
     */
    public static function evaluerPromotion(
        ?string $gradeActuel,
        array $certs,
        ?Carbon $dNaissance,
        ?Carbon $dEntree,
        ?Carbon $dPromo,
        Carbon $refDate,
        bool $conditionsBase,
        ?Carbon $ageRefDate = null
    ): ?array {
        $grade = self::normaliserGrade($gradeActuel);
        if (!in_array($grade, self::GRADES_AVEC_REGLE_PROMOTION, true)) {
            return null;
        }

        $ancGrade = $dPromo
            ? (int) $dPromo->diffInYears($refDate)
            : ($dEntree ? (int) $dEntree->diffInYears($refDate) : 0);
        $ancTotale = $dEntree ? (int) $dEntree->diffInYears($refDate) : 0;
        $age = $dNaissance
            ? (int) ($ageRefDate ? $dNaissance->diffInYears($ageRefDate) : $dNaissance->age)
            : null;
        $datePromoManquante = ($dPromo === null && $dEntree !== null && !in_array($grade, ['Soldat 2', 'Soldat 1'], true));

        $result = null;

        switch ($grade) {
            case 'Soldat 2':
            case 'Soldat 1':
                if ($conditionsBase && $ancTotale >= 5 && self::hasAnyCert($certs, self::CERTS_CAT1_OU_SUP)) {
                    $result = [
                        'grade_cible' => 'Caporal',
                        'date_anciennete' => $dEntree?->copy()->addYears(5),
                        'detail' => '',
                    ];
                }
                break;

            case 'Caporal':
                if ($conditionsBase && $age !== null && $ancGrade >= 3) {
                    $date3Ans = self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3);
                    if (self::hasAnyCert($certs, self::CERTS_CAT2_OU_SUP)) {
                        if ($age < 47) {
                            $result = [
                                'grade_cible' => 'Sergent',
                                'date_anciennete' => $date3Ans,
                                'detail' => '',
                            ];
                        }
                    } elseif (self::hasAnyCert($certs, ['CAT1']) && $age >= 47) {
                        $result = [
                            'grade_cible' => 'Caporal-chef',
                            'date_anciennete' => $date3Ans,
                            'detail' => 'âge ≥ 47 ans',
                        ];
                    }
                }
                break;

            case 'Sergent':
                if ($conditionsBase && $ancGrade >= 2 && $ancTotale >= 5) {
                    $result = [
                        'grade_cible' => 'Sergent-Chef',
                        'date_anciennete' => self::maxDates([
                            self::addYearsFromPromoOrEntree($dPromo, $dEntree, 2),
                            $dEntree?->copy()->addYears(5),
                        ]),
                        'detail' => '',
                    ];
                }
                break;

            case 'Sergent-Chef':
                if ($conditionsBase && $ancGrade >= 3) {
                    $result = [
                        'grade_cible' => 'Adjudant',
                        'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3),
                        'detail' => '',
                    ];
                }
                break;

            case 'Adjudant':
                if ($conditionsBase && $ancGrade >= 2) {
                    $result = [
                        'grade_cible' => 'Adjudant-Chef',
                        'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 2),
                        'detail' => '',
                    ];
                }
                break;

            case 'Adjudant-Chef':
                if ($conditionsBase && $age !== null && $ancGrade >= 3 && self::hasAnyCert($certs, self::CERTS_BA2_OU_SUP)) {
                    if ($age >= 45) {
                        $result = [
                            'grade_cible' => 'Adjudant-Chef major',
                            'date_anciennete' => self::maxDates([
                                self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3),
                                $dNaissance->copy()->addYears(45),
                            ]),
                            'detail' => 'âge ≥ 45 ans',
                        ];
                    } elseif ($ancTotale >= 15) {
                        $result = [
                            'grade_cible' => 'Sous-lieutenant',
                            'date_anciennete' => self::maxDates([
                                self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3),
                                $dEntree?->copy()->addYears(15),
                            ]),
                            'detail' => 'BA2 + 15 ans service',
                        ];
                    }
                }
                break;

            case 'Adjudant-Chef major':
                if ($conditionsBase && $ancGrade >= 2 && $ancTotale >= 15 && self::hasAnyCert($certs, self::CERTS_BA2_OU_SUP)) {
                    $result = [
                        'grade_cible' => 'Sous-lieutenant',
                        'date_anciennete' => self::maxDates([
                            self::addYearsFromPromoOrEntree($dPromo, $dEntree, 2),
                            $dEntree?->copy()->addYears(15),
                        ]),
                        'detail' => 'BA2 + 15 ans service',
                    ];
                }
                break;

            case 'Sous-lieutenant':
                if ($ancGrade >= 2) {
                    $result = ['grade_cible' => 'Lieutenant', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 2), 'detail' => ''];
                }
                break;

            case 'Lieutenant':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Capitaine', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3), 'detail' => ''];
                }
                break;

            case 'Capitaine':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Commandant', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3), 'detail' => ''];
                }
                break;

            case 'Commandant':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Lieutenant-colonel', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3), 'detail' => ''];
                }
                break;

            case 'Lieutenant-colonel':
                if ($ancGrade >= 2) {
                    $result = ['grade_cible' => 'Colonel', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 2), 'detail' => ''];
                }
                break;

            case 'Colonel':
                if ($ancGrade >= 6) {
                    $result = ['grade_cible' => 'Colonel-Major', 'date_anciennete' => self::addYearsFromPromoOrEntree($dPromo, $dEntree, 6), 'detail' => ''];
                }
                break;
        }

        if ($result === null) {
            return null;
        }

        $result['date_promo_manquante'] = $datePromoManquante;
        return $result;
    }

    /**
     * Évalue la promotion pour le Tableau d'Avancement uniquement :
     * retourne d'abord les candidats remplissant toutes les conditions (diplôme inclus),
     * puis en 2e critère les Sous-Officiers & Militaires du Rang remplissant toutes les
     * conditions d'ancienneté et d'âge mais sans le diplôme requis (classés en dernier).
     *
     * @param  array<int, string>  $certs
     * @return array{grade_cible: string, date_anciennete: ?Carbon, detail: string, diplome_requis_valide: bool, diplome_manquant: ?string}|null
     */
    public static function evaluerPromotionPourAvancement(
        ?string $gradeActuel,
        array $certs,
        ?Carbon $dNaissance,
        ?Carbon $dEntree,
        ?Carbon $dPromo,
        Carbon $refDate,
        bool $conditionsBase,
        ?Carbon $ageRefDate = null
    ): ?array {
        $statutaire = self::evaluerPromotion(
            $gradeActuel,
            $certs,
            $dNaissance,
            $dEntree,
            $dPromo,
            $refDate,
            $conditionsBase,
            $ageRefDate
        );

        if ($statutaire !== null) {
            return $statutaire + [
                'diplome_requis_valide' => true,
                'diplome_manquant' => null,
            ];
        }

        $grade = self::normaliserGrade($gradeActuel);
        if (!$conditionsBase || \App\Models\Grade::isOfficier($grade)) {
            return null;
        }

        $ancGrade = $dPromo
            ? (int) $dPromo->diffInYears($refDate)
            : ($dEntree ? (int) $dEntree->diffInYears($refDate) : 0);
        $ancTotale = $dEntree ? (int) $dEntree->diffInYears($refDate) : 0;
        $age = $dNaissance
            ? (int) ($ageRefDate ? $dNaissance->diffInYears($ageRefDate) : $dNaissance->age)
            : null;

        switch ($grade) {
            case 'Soldat 2':
            case 'Soldat 1':
                if ($ancTotale >= 5) {
                    return [
                        'grade_cible' => 'Caporal',
                        'date_anciennete' => $dEntree?->copy()->addYears(5),
                        'detail' => 'Sans diplôme (CAT1 manquant)',
                        'diplome_requis_valide' => false,
                        'diplome_manquant' => 'CAT1',
                    ];
                }
                return null;

            case 'Caporal':
                if ($age === null || $ancGrade < 3) {
                    return null;
                }
                $date3Ans = self::addYearsFromPromoOrEntree($dPromo, $dEntree, 3);
                if ($age < 47) {
                    return [
                        'grade_cible' => 'Sergent',
                        'date_anciennete' => $date3Ans,
                        'detail' => 'Sans diplôme (CAT2 manquant)',
                        'diplome_requis_valide' => false,
                        'diplome_manquant' => 'CAT2',
                    ];
                }
                return [
                    'grade_cible' => 'Caporal-chef',
                    'date_anciennete' => $date3Ans,
                    'detail' => 'Sans diplôme (CAT1 manquant) · âge ≥ 47 ans',
                    'diplome_requis_valide' => false,
                    'diplome_manquant' => 'CAT1',
                ];

            case 'Adjudant-Chef':
                if ($age === null || $ancGrade < 3) {
                    return null;
                }
                if ($age >= 45) {
                    return [
                        'grade_cible' => 'Adjudant-Chef major',
                        'date_anciennete' => self::maxDates([
                            $dPromo?->copy()->addYears(3),
                            $dNaissance->copy()->addYears(45),
                        ]),
                        'detail' => 'Sans diplôme (BA2 manquant) · âge ≥ 45 ans',
                        'diplome_requis_valide' => false,
                        'diplome_manquant' => 'BA2',
                    ];
                }
                if ($ancTotale >= 15) {
                    return [
                        'grade_cible' => 'Sous-lieutenant',
                        'date_anciennete' => self::maxDates([
                            $dPromo?->copy()->addYears(3),
                            $dEntree?->copy()->addYears(15),
                        ]),
                        'detail' => 'Sans diplôme (BA2 manquant) · 15 ans service',
                        'diplome_requis_valide' => false,
                        'diplome_manquant' => 'BA2',
                    ];
                }
                return null;

            case 'Adjudant-Chef major':
                if ($ancGrade >= 2 && $ancTotale >= 15) {
                    return [
                        'grade_cible' => 'Sous-lieutenant',
                        'date_anciennete' => self::maxDates([
                            $dPromo?->copy()->addYears(2),
                            $dEntree?->copy()->addYears(15),
                        ]),
                        'detail' => 'Sans diplôme (BA2 manquant) · 15 ans service',
                        'diplome_requis_valide' => false,
                        'diplome_manquant' => 'BA2',
                    ];
                }
                return null;
        }

        return null;
    }

    /**
     * Évalue les formations éligibles en tenant compte du dernier diplôme obtenu.
     *
     * @param  array<int, string>  $certs
     * @param  array<string, ?string>  $certDates  Map niveau_certificat => date_obtention (Y-m-d)
     * @return array<int, array{formation: string, nom_formation: string, detail: string, date_conditions: ?Carbon}>
     */
    public static function evaluerFormations(
        ?string $gradeActuel,
        array $certs,
        array $certDates,
        ?Carbon $dNaissance,
        ?Carbon $dEntree,
        ?Carbon $dPromo,
        Carbon $refDate,
        bool $conditionsBase,
        bool $aPermisConduire,
        ?Carbon $ageRefDate = null
    ): array {
        $grade = self::normaliserGrade($gradeActuel);
        $ancGrade = $dPromo
            ? (int) $dPromo->diffInYears($refDate)
            : ($dEntree ? (int) $dEntree->diffInYears($refDate) : 0);
        $ancTotale = $dEntree ? (int) $dEntree->diffInYears($refDate) : 0;
        $age = $dNaissance
            ? (int) ($ageRefDate ? $dNaissance->diffInYears($ageRefDate) : $dNaissance->age)
            : 0;

        $formations = [];

        // CAT1 (si pas déjà CAT1 ou diplôme supérieur)
        if (in_array($grade, ['Soldat 2', 'Soldat 1'], true) && $conditionsBase && $ancTotale >= 5) {
            if (!self::hasAnyCert($certs, self::CERTS_CAT1_OU_SUP)) {
                $formations[] = [
                    'formation' => 'CAT1',
                    'nom_formation' => "Certificat d'Aptitude Technique Niveau 1",
                    'detail' => '',
                    'date_conditions' => $dEntree?->copy()->addYears(5),
                ];
            }
        }

        // CAT2 (si pas déjà CAT2 ou diplôme supérieur)
        if ($grade === 'Caporal' && $conditionsBase && $dNaissance && $age < 47 && $ancGrade >= 3) {
            if (!self::hasAnyCert($certs, self::CERTS_CAT2_OU_SUP) && in_array('CAT1', $certs, true)) {
                $dCond = !empty($certDates['CAT1']) ? Carbon::parse($certDates['CAT1'])->addYears(3) : null;
                $formations[] = [
                    'formation' => 'CAT2',
                    'nom_formation' => "Certificat d'Aptitude Technique Niveau 2",
                    'detail' => '',
                    'date_conditions' => $dCond,
                ];
            }
        }

        // CIA (si pas déjà CIA ou diplôme supérieur)
        if (in_array($grade, ['Sergent', 'Sergent-Chef', 'Adjudant', 'Adjudant-Chef'], true) && $conditionsBase && $aPermisConduire) {
            if (!self::hasAnyCert($certs, self::CERTS_CIA_OU_SUP)) {
                $formations[] = [
                    'formation' => 'CIA',
                    'nom_formation' => "Certificat d'Instruction d'Armes",
                    'detail' => 'permis de conduire requis',
                    'date_conditions' => null,
                ];
            }
        }

        // BA1 (si pas déjà BA1, BA2 ou équivalent CIA + BE)
        if (in_array($grade, ['Sergent-Chef', 'Adjudant', 'Adjudant-Chef'], true) && $conditionsBase && $ancTotale >= 8) {
            if (!self::hasAnyCert($certs, self::CERTS_BA1_OU_SUP) && self::hasAnyCert($certs, ['CIA'])) {
                $dCond = !empty($certDates['CIA']) ? Carbon::parse($certDates['CIA'])->addYears(3) : null;
                $formations[] = [
                    'formation' => 'BA1',
                    'nom_formation' => "Brevet d'Arme N1",
                    'detail' => '',
                    'date_conditions' => $dCond,
                ];
            }
        }

        // BA2 (débloqué par BA1 ou par l'équivalence CIA + BE = BA1)
        if (in_array($grade, ['Adjudant', 'Adjudant-Chef'], true) && $conditionsBase) {
            if (!self::hasAnyCert($certs, self::CERTS_BA2_OU_SUP) && self::hasAnyCert($certs, ['BA1'])) {
                $dBaseBa1 = !empty($certDates['BA1'])
                    ? Carbon::parse($certDates['BA1'])
                    : self::maxDates([
                        !empty($certDates['CIA']) ? Carbon::parse($certDates['CIA']) : null,
                        !empty($certDates['BE']) ? Carbon::parse($certDates['BE']) : null,
                    ]);
                $dCond = $dBaseBa1 ? $dBaseBa1->copy()->addYears(3) : null;
                $formations[] = [
                    'formation' => 'BA2',
                    'nom_formation' => "Brevet d'Arme N2",
                    'detail' => '',
                    'date_conditions' => $dCond,
                ];
            }
        }

        // APLI (si pas déjà APLI ou diplôme officier supérieur)
        if (in_array($grade, ['Sous-lieutenant', 'Lieutenant', 'Capitaine'], true) && $dNaissance && $age <= 50) {
            if (!self::hasAnyCert($certs, self::CERTS_APLI_OU_SUP)) {
                $formations[] = [
                    'formation' => 'APLI',
                    'nom_formation' => "Cour d'Application",
                    'detail' => 'âge ≤ 50 ans',
                    'date_conditions' => null,
                ];
            }
        }

        // CFCU
        if (in_array($grade, ['Lieutenant', 'Capitaine'], true)) {
            if (!self::hasAnyCert($certs, self::CERTS_CFCU_OU_SUP) && ($grade === 'Capitaine' || in_array('APLI', $certs, true))) {
                $formations[] = [
                    'formation' => 'CFCU',
                    'nom_formation' => "Cour des Futurs Commandants d'Unité",
                    'detail' => $grade === 'Capitaine' ? 'grade Capitaine' : 'APLI validé',
                    'date_conditions' => null,
                ];
            }
        }

        // CEM (Cour d'État-Major / EEM)
        if (in_array($grade, ['Capitaine', 'Commandant'], true)) {
            if (!self::hasAnyCert($certs, self::CERTS_CEM_OU_SUP) && $dNaissance && $age <= 45) {
                if (($grade === 'Capitaine' && $ancGrade >= 3) || $grade === 'Commandant') {
                    $formations[] = [
                        'formation' => 'CEM',
                        'nom_formation' => "Cour d'État-Major",
                        'detail' => 'âge ≤ 45 ans',
                        'date_conditions' => null,
                    ];
                }
            }
        }

        // CERT_EM
        if ($grade === 'Commandant' && $dNaissance && $age > 45) {
            if (!self::hasAnyCert($certs, self::CERTS_CERT_EM_OU_SUP)) {
                $formations[] = [
                    'formation' => 'CERT_EM',
                    'nom_formation' => "Certificat d'État-Major",
                    'detail' => 'âge > 45 ans',
                    'date_conditions' => null,
                ];
            }
        }

        // ECOLE_GUERRE
        if (in_array($grade, ['Lieutenant-colonel', 'Colonel', 'Colonel-Major'], true) && $ancGrade >= 2 && $dNaissance && $age <= 53) {
            if (!self::hasAnyCert($certs, self::CERTS_ECOLE_GUERRE_OU_SUP)) {
                $formations[] = [
                    'formation' => 'ECOLE_GUERRE',
                    'nom_formation' => "École de Guerre",
                    'detail' => 'âge ≤ 53 ans',
                    'date_conditions' => null,
                ];
            }
        }

        return $formations;
    }

    private static function hasAnyCert(array $certs, array $niveaux): bool
    {
        if (count(array_intersect($certs, $niveaux)) > 0) {
            return true;
        }

        // Équivalence statutaire : CIA + BE = BA1
        if (in_array('BA1', $niveaux, true) && in_array('CIA', $certs, true) && in_array('BE', $certs, true)) {
            return true;
        }

        return false;
    }

    private static function addYearsFromPromoOrEntree(?Carbon $dPromo, ?Carbon $dEntree, int $years): ?Carbon
    {
        $base = $dPromo ?? $dEntree;
        return $base ? $base->copy()->addYears($years) : null;
    }

    /**
     * @param  array<int, ?Carbon>  $dates
     */
    private static function maxDates(array $dates): ?Carbon
    {
        $valid = array_values(array_filter($dates));
        if (empty($valid)) {
            return null;
        }
        $max = $valid[0];
        foreach ($valid as $d) {
            if ($d->gt($max)) {
                $max = $d;
            }
        }
        return $max;
    }
}
