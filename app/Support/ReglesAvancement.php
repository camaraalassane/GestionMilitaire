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
        Carbon|string|null $dNaissance,
        Carbon|string|null $dEntree,
        Carbon|string|null $dPromo,
        Carbon $refDate,
        bool $conditionsBase,
        ?Carbon $ageRefDate = null
    ): ?array {
        $grade = self::normaliserGrade($gradeActuel);
        if (!in_array($grade, self::GRADES_AVEC_REGLE_PROMOTION, true)) {
            return null;
        }

        $refYmd = [$refDate->year, $refDate->month, $refDate->day];
        $naissYmd = self::parseYmd($dNaissance);
        $entreeYmd = self::parseYmd($dEntree);
        $promoYmd = self::parseYmd($dPromo);

        $ancGrade = $promoYmd
            ? self::completedYears($promoYmd, $refYmd)
            : ($entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0);
        $ancTotale = $entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0;

        $age = null;
        if ($naissYmd !== null) {
            if ($ageRefDate !== null) {
                $age = self::completedYears($naissYmd, [$ageRefDate->year, $ageRefDate->month, $ageRefDate->day]);
            } else {
                $today = Carbon::today();
                $age = self::completedYears($naissYmd, [$today->year, $today->month, $today->day]);
            }
        }
        $datePromoManquante = ($promoYmd === null && $entreeYmd !== null && !in_array($grade, ['Soldat 2', 'Soldat 1'], true));

        $result = null;

        switch ($grade) {
            case 'Soldat 2':
            case 'Soldat 1':
                if ($conditionsBase && $ancTotale >= 5 && self::hasAnyCert($certs, self::CERTS_CAT1_OU_SUP)) {
                    $result = [
                        'grade_cible' => 'Caporal',
                        'date_anciennete' => self::addYearsCarbon($entreeYmd, 5),
                        'detail' => '',
                    ];
                }
                break;

            case 'Caporal':
                if ($conditionsBase && $age !== null && $ancGrade >= 3) {
                    if (self::hasAnyCert($certs, self::CERTS_CAT2_OU_SUP)) {
                        if ($age < 47) {
                            $result = [
                                'grade_cible' => 'Sergent',
                                'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                                'detail' => '',
                            ];
                        }
                    } elseif (self::hasAnyCert($certs, ['CAT1']) && $age >= 47) {
                        $result = [
                            'grade_cible' => 'Caporal-chef',
                            'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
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
                            self::addYearsFromYmd($promoYmd, $entreeYmd, 2),
                            self::addYearsCarbon($entreeYmd, 5),
                        ]),
                        'detail' => '',
                    ];
                }
                break;

            case 'Sergent-Chef':
                if ($conditionsBase && $ancGrade >= 3) {
                    $result = [
                        'grade_cible' => 'Adjudant',
                        'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                        'detail' => '',
                    ];
                }
                break;

            case 'Adjudant':
                if ($conditionsBase && $ancGrade >= 2) {
                    $result = [
                        'grade_cible' => 'Adjudant-Chef',
                        'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 2),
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
                                self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                                self::addYearsCarbon($naissYmd, 45),
                            ]),
                            'detail' => 'âge ≥ 45 ans',
                        ];
                    } elseif ($ancTotale >= 15) {
                        $result = [
                            'grade_cible' => 'Sous-lieutenant',
                            'date_anciennete' => self::maxDates([
                                self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                                self::addYearsCarbon($entreeYmd, 15),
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
                            self::addYearsFromYmd($promoYmd, $entreeYmd, 2),
                            self::addYearsCarbon($entreeYmd, 15),
                        ]),
                        'detail' => 'BA2 + 15 ans service',
                    ];
                }
                break;

            case 'Sous-lieutenant':
                if ($ancGrade >= 2) {
                    $result = ['grade_cible' => 'Lieutenant', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 2), 'detail' => ''];
                }
                break;

            case 'Lieutenant':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Capitaine', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3), 'detail' => ''];
                }
                break;

            case 'Capitaine':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Commandant', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3), 'detail' => ''];
                }
                break;

            case 'Commandant':
                if ($ancGrade >= 3) {
                    $result = ['grade_cible' => 'Lieutenant-colonel', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 3), 'detail' => ''];
                }
                break;

            case 'Lieutenant-colonel':
                if ($ancGrade >= 2) {
                    $result = ['grade_cible' => 'Colonel', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 2), 'detail' => ''];
                }
                break;

            case 'Colonel':
                if ($ancGrade >= 6) {
                    $result = ['grade_cible' => 'Colonel-Major', 'date_anciennete' => self::addYearsFromYmd($promoYmd, $entreeYmd, 6), 'detail' => ''];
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
        Carbon|string|null $dNaissance,
        Carbon|string|null $dEntree,
        Carbon|string|null $dPromo,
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

        $refYmd = [$refDate->year, $refDate->month, $refDate->day];
        $naissYmd = self::parseYmd($dNaissance);
        $entreeYmd = self::parseYmd($dEntree);
        $promoYmd = self::parseYmd($dPromo);

        $ancGrade = $promoYmd
            ? self::completedYears($promoYmd, $refYmd)
            : ($entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0);
        $ancTotale = $entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0;

        $age = null;
        if ($naissYmd !== null) {
            if ($ageRefDate !== null) {
                $age = self::completedYears($naissYmd, [$ageRefDate->year, $ageRefDate->month, $ageRefDate->day]);
            } else {
                $today = Carbon::today();
                $age = self::completedYears($naissYmd, [$today->year, $today->month, $today->day]);
            }
        }

        switch ($grade) {
            case 'Soldat 2':
            case 'Soldat 1':
                if ($ancTotale >= 5) {
                    return [
                        'grade_cible' => 'Caporal',
                        'date_anciennete' => self::addYearsCarbon($entreeYmd, 5),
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
                $date3Ans = self::addYearsFromYmd($promoYmd, $entreeYmd, 3);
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
                            self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                            self::addYearsCarbon($naissYmd, 45),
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
                            self::addYearsFromYmd($promoYmd, $entreeYmd, 3),
                            self::addYearsCarbon($entreeYmd, 15),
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
                            self::addYearsFromYmd($promoYmd, $entreeYmd, 2),
                            self::addYearsCarbon($entreeYmd, 15),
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
        Carbon|string|null $dNaissance,
        Carbon|string|null $dEntree,
        Carbon|string|null $dPromo,
        Carbon $refDate,
        bool $conditionsBase,
        bool $aPermisConduire,
        ?Carbon $ageRefDate = null
    ): array {
        $grade = self::normaliserGrade($gradeActuel);
        $refYmd = [$refDate->year, $refDate->month, $refDate->day];
        $naissYmd = self::parseYmd($dNaissance);
        $entreeYmd = self::parseYmd($dEntree);
        $promoYmd = self::parseYmd($dPromo);

        $ancGrade = $promoYmd
            ? self::completedYears($promoYmd, $refYmd)
            : ($entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0);
        $ancTotale = $entreeYmd ? self::completedYears($entreeYmd, $refYmd) : 0;

        $age = 0;
        if ($naissYmd !== null) {
            if ($ageRefDate !== null) {
                $age = self::completedYears($naissYmd, [$ageRefDate->year, $ageRefDate->month, $ageRefDate->day]);
            } else {
                $today = Carbon::today();
                $age = self::completedYears($naissYmd, [$today->year, $today->month, $today->day]);
            }
        }

        $formations = [];

        // CAT1 (si pas déjà CAT1 ou diplôme supérieur)
        if (in_array($grade, ['Soldat 2', 'Soldat 1'], true) && $conditionsBase && $ancTotale >= 5) {
            if (!self::hasAnyCert($certs, self::CERTS_CAT1_OU_SUP)) {
                $formations[] = [
                    'formation' => 'CAT1',
                    'nom_formation' => "Certificat d'Aptitude Technique Niveau 1",
                    'detail' => '',
                    'date_conditions' => self::addYearsCarbon($entreeYmd, 5),
                ];
            }
        }

        // CAT2 (si pas déjà CAT2 ou diplôme supérieur)
        if ($grade === 'Caporal' && $conditionsBase && $naissYmd !== null && $age < 47 && $ancGrade >= 3) {
            if (!self::hasAnyCert($certs, self::CERTS_CAT2_OU_SUP) && in_array('CAT1', $certs, true)) {
                $dCond = !empty($certDates['CAT1']) ? self::addYearsCarbon(self::parseYmd($certDates['CAT1']), 3) : null;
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
                $dCond = !empty($certDates['CIA']) ? self::addYearsCarbon(self::parseYmd($certDates['CIA']), 3) : null;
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
                    ? self::addYearsCarbon(self::parseYmd($certDates['BA1']), 0)
                    : self::maxDates([
                        !empty($certDates['CIA']) ? self::addYearsCarbon(self::parseYmd($certDates['CIA']), 0) : null,
                        !empty($certDates['BE']) ? self::addYearsCarbon(self::parseYmd($certDates['BE']), 0) : null,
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
        if (in_array($grade, ['Sous-lieutenant', 'Lieutenant', 'Capitaine'], true) && $naissYmd !== null && $age <= 50) {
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
            if (!self::hasAnyCert($certs, self::CERTS_CEM_OU_SUP) && $naissYmd !== null && $age <= 45) {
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
        if ($grade === 'Commandant' && $naissYmd !== null && $age > 45) {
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
        if (in_array($grade, ['Lieutenant-colonel', 'Colonel', 'Colonel-Major'], true) && $ancGrade >= 2 && $naissYmd !== null && $age <= 53) {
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

    /**
     * @return array{0: int, 1: int, 2: int}|null
     */
    private static function parseYmd(mixed $date): ?array
    {
        if ($date === null || $date === '') {
            return null;
        }
        if ($date instanceof \DateTimeInterface) {
            return [(int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j')];
        }
        $str = (string) $date;
        if (strlen($str) >= 10 && $str[4] === '-' && $str[7] === '-') {
            $y = (int) substr($str, 0, 4);
            $m = (int) substr($str, 5, 2);
            $d = (int) substr($str, 8, 2);
            if ($y > 0 && $m >= 1 && $m <= 12 && $d >= 1 && $d <= 31) {
                return [$y, $m, $d];
            }
        }
        $parsed = Carbon::parse($date);
        return [$parsed->year, $parsed->month, $parsed->day];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}|null  $from
     * @param  array{0: int, 1: int, 2: int}  $to
     */
    private static function completedYears(?array $from, array $to): int
    {
        if ($from === null) {
            return 0;
        }
        [$y1, $m1, $d1] = $from;
        [$y2, $m2, $d2] = $to;

        if ($y1 > $y2 || ($y1 === $y2 && ($m1 > $m2 || ($m1 === $m2 && $d1 > $d2)))) {
            return -self::completedYears($to, $from);
        }

        $years = $y2 - $y1;
        if ($m2 < $m1 || ($m2 === $m1 && $d2 < $d1)) {
            $years--;
        }
        return $years;
    }

    /**
     * @param  array{0: int, 1: int, 2: int}|null  $ymd
     */
    private static function addYearsCarbon(?array $ymd, int $years): ?Carbon
    {
        if ($ymd === null) {
            return null;
        }
        return Carbon::create($ymd[0] + $years, $ymd[1], $ymd[2], 0, 0, 0);
    }

    /**
     * @param  array{0: int, 1: int, 2: int}|null  $promoYmd
     * @param  array{0: int, 1: int, 2: int}|null  $entreeYmd
     */
    private static function addYearsFromYmd(?array $promoYmd, ?array $entreeYmd, int $years): ?Carbon
    {
        return self::addYearsCarbon($promoYmd ?? $entreeYmd, $years);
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
