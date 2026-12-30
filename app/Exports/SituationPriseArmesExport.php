<?php

namespace App\Exports;

use App\Exports\Sheets\SpaEvolutionSheet;
use App\Exports\Sheets\SpaFemininSheet;
use App\Exports\Sheets\SpaRegistreSheet;
use App\Exports\Sheets\SpaTableauASheet;
use App\Exports\Sheets\SpaTableauxBSheet;
use App\Exports\Sheets\SpaVariationSheet;
use App\Models\RegistreOperationnel;
use App\Services\SituationPriseArmeService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SituationPriseArmesExport implements WithMultipleSheets
{
    public function __construct(
        private string $tab = 'global',
        private ?int $annee = null
    ) {
        $this->annee = $this->annee ?: (int) now()->year;
    }

    public function sheets(): array
    {
        $service = app(SituationPriseArmeService::class);
        $donnees = $service->calculerDonneesSPA($this->annee);
        $registres = $service->listerRegistres();

        $moisLabel = mb_strtoupper(now()->locale('fr')->translatedFormat('F Y'));

        $sheetSpa = new SpaTableauASheet($donnees['tableauA'], $moisLabel);
        $sheetTableauxB = new SpaTableauxBSheet($donnees['tableauxB'], $moisLabel);
        $sheetFeminin = new SpaFemininSheet($donnees['feminin'], $moisLabel);
        $sheetEvolution = new SpaEvolutionSheet($donnees['evolution']);
        $sheetVariation = new SpaVariationSheet($donnees['variation'], $donnees['evolution']);

        $buildRegistreRows = function (int $typeCode) use ($registres): array {
            $filtered = array_values(array_filter($registres, fn ($r) => (int) $r['type_registre_code'] === $typeCode));
            $out = [];
            foreach ($filtered as $i => $r) {
                $num = $r['numero_ordre'] ?? ($i + 1);
                if ($typeCode === RegistreOperationnel::TYPE_DISPARU) {
                    $out[] = [
                        $num,
                        $r['matricule'] ?? '',
                        $r['prenom'] ?? '',
                        $r['nom'] ?? '',
                        $r['grade'] ?? '',
                        $r['date_naissance'] ?? '',
                        $r['date_incorporation'] ?? '',
                        $r['corps_ou_arme'] ?? ($r['unite'] ?? ''),
                        $r['operation'] ?? '',
                        $r['service_commande'] ?? '',
                        $r['date_engagement'] ?? '',
                        $r['date_evenement'] ?? '',
                        $r['date_avis_recherche'] ?? '',
                        $r['circonstances'] ?? '',
                    ];
                } elseif ($typeCode === RegistreOperationnel::TYPE_BLESSE) {
                    $out[] = [
                        $num,
                        $r['matricule'] ?? '',
                        $r['prenom'] ?? '',
                        $r['nom'] ?? '',
                        $r['grade'] ?? '',
                        $r['date_naissance'] ?? '',
                        $r['date_incorporation'] ?? '',
                        $r['corps_ou_arme'] ?? ($r['unite'] ?? ''),
                        $r['operation'] ?? '',
                        $r['service_commande'] ?? '',
                        $r['date_engagement'] ?? '',
                        $r['date_evenement'] ?? '',
                        $r['circonstances'] ?? '',
                        $r['avis_medecin'] ?? '',
                    ];
                } elseif ($typeCode === RegistreOperationnel::TYPE_DECEDE) {
                    $out[] = [
                        $num,
                        $r['matricule'] ?? '',
                        $r['prenom'] ?? '',
                        $r['nom'] ?? '',
                        $r['grade'] ?? '',
                        $r['corps_ou_arme'] ?? ($r['unite'] ?? ''),
                        $r['date_naissance'] ?? '',
                        $r['date_incorporation'] ?? '',
                        $r['date_evenement'] ?? '',
                        $r['circonstances'] ?? '',
                        $r['lieu'] ?? '',
                    ];
                } elseif ($typeCode === RegistreOperationnel::TYPE_DESERTION) {
                    $out[] = [
                        $num,
                        $r['corps_ou_arme'] ?? '',
                        $r['grade'] ?? '',
                        $r['prenom'] ?? '',
                        $r['nom'] ?? '',
                        $r['matricule'] ?? '',
                        $r['unite'] ?? '',
                        $r['date_evenement'] ?? '',
                        $r['observations'] ?? ($r['circonstances'] ?? ''),
                    ];
                } else {
                    $out[] = [
                        $num,
                        $r['matricule'] ?? '',
                        $r['prenom'] ?? '',
                        $r['nom'] ?? '',
                        $r['grade'] ?? '',
                        $r['corps_ou_arme'] ?? ($r['unite'] ?? ''),
                        $r['date_naissance'] ?? '',
                        $r['date_incorporation'] ?? '',
                        $r['date_evenement'] ?? '',
                        $r['lieu'] ?? '',
                        $r['observations'] ?? '',
                    ];
                }
            }
            return $out;
        };

        $sheetDisparus = new SpaRegistreSheet(
            'ETAT DE SUIVI PORTE DISPARUS',
            "III. L'ETAT DE SUIVI DES PORTES DISPARUS",
            "MOIS DE {$moisLabel}",
            ['N°', 'N° Mle', 'PRENOMS', 'NOM', 'GRADE', 'DATE DE NAISSANCE', "DATE D'INCORPORATION", 'CORPS OU ARME', 'OPERATION', 'SERVICE COMMANDE', "DATE D'ENGAGEMENT", 'DATE DE DESENGAGEMENT / DISPARITION', 'DATE AVIS RECHERCHE DE LA PREVOTE', 'CIRCONSTANCE DE LA DISPARITION'],
            $buildRegistreRows(RegistreOperationnel::TYPE_DISPARU)
        );

        $sheetBlesses = new SpaRegistreSheet(
            'ETAT DE SUIVI BLESSES DE GUERRE',
            "IV. L'ETAT DE SUIVI DES BLESSES DE GUERRE OU EN SERVICE COMMANDE",
            "MOIS DE {$moisLabel}",
            ['N°', 'Mle', 'PRENOMS', 'NOM', 'GRADE', 'DATE DE NAISSANCE', "DATE D'INCORP", 'CORPS OU ARME', 'OPERATION', 'SERVICE COMMANDE', "DATE D'ENGAGEMENT", 'DATE DE DESENGAGEMENT', 'DATE ET CIRCONSTANCE DE LA BLESSURE', 'AVIS DU MEDECIN'],
            $buildRegistreRows(RegistreOperationnel::TYPE_BLESSE)
        );

        $sheetDecedes = new SpaRegistreSheet(
            'DECEDES',
            "V. LA LISTE DES MILITAIRES DECEDES EN OPERATION OU EN SERVICE COMMANDE OU D'AUTRES CIRCONSTANCES DE DECES",
            "MOIS DE {$moisLabel}",
            ['N°', 'Mle', 'PRENOMS', 'NOM', 'GRADE', 'CORPS OU ARME', 'DATE DE NAISSANCE', "DATE D'INCORPORATION", 'DATE DECES', 'CIRCONSTANCES DECES', 'LIEU DE DECES'],
            $buildRegistreRows(RegistreOperationnel::TYPE_DECEDE)
        );

        $sheetDesertion = new SpaRegistreSheet(
            'DESERTION',
            "VI. L'ETAT DES MILITAIRES EN DESERTION",
            "MOIS DE {$moisLabel}",
            ['N°', 'ARME', 'GRADE', 'PRENOMS', 'NOM', 'MLE', 'UNITE', 'DATE DE DESERTION', 'OBSERVATIONS'],
            $buildRegistreRows(RegistreOperationnel::TYPE_DESERTION)
        );

        $sheetCaptivite = new SpaRegistreSheet(
            'CAPTIVITE',
            "VIII. LA LISTE DES MILITAIRES EN CAPTIVITE POUR DES RAISONS DE SERVICE",
            "MOIS DE {$moisLabel}",
            ['N°', 'Mle', 'PRENOMS', 'NOM', 'GRADE', 'CORPS OU ARME', 'DATE DE NAISSANCE', "DATE D'INCORPORATION", 'DATE DE CAPTIVITE', 'LIEU DE CAPTIVITE', 'OBSERVATIONS'],
            $buildRegistreRows(RegistreOperationnel::TYPE_CAPTIVITE)
        );

        return match ($this->tab) {
            'spa' => [$sheetSpa],
            'tableaux' => [$sheetTableauxB],
            'feminin' => [$sheetFeminin],
            'disparus' => [$sheetDisparus],
            'blesses' => [$sheetBlesses],
            'decedes' => [$sheetDecedes],
            'deserteurs' => [$sheetDesertion],
            'evolution' => [$sheetEvolution],
            'variation' => [$sheetVariation],
            'captivite' => [$sheetCaptivite],
            default => [
                $sheetSpa,
                $sheetTableauxB,
                $sheetFeminin,
                $sheetDisparus,
                $sheetBlesses,
                $sheetDecedes,
                $sheetDesertion,
                $sheetEvolution,
                $sheetVariation,
                $sheetCaptivite,
            ],
        };
    }
}
