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
use App\Support\SpaReferentiel;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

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

    /**
     * Génère le classeur Excel dans un fichier temporaire avec les sauts de page
     * verticaux (<colBreaks>) corrigés (contourne le bug PhpSpreadsheet sur BREAK_COLUMN).
     */
    public function toTemporaryXlsx(): string
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'spa_export_');
        $tmpPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        file_put_contents($tmpPath, Excel::raw($this, ExcelFormat::XLSX));
        self::injectColumnPageBreaks($tmpPath);

        return $tmpPath;
    }

    /**
     * Injecte des balises <colBreaks> valides dans les feuilles "SPA" et "Tableaux "
     * afin de séparer proprement chaque tableau sur sa propre page en Aperçu Mise en page.
     */
    public static function injectColumnPageBreaks(string $xlsxPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($xlsxPath) !== true) {
            return;
        }

        try {
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($workbookXml === false || $relsXml === false) {
                return;
            }

            $workbook = @simplexml_load_string($workbookXml);
            $rels = @simplexml_load_string($relsXml);
            if ($workbook === false || $rels === false) {
                return;
            }

            $relTargets = [];
            foreach ($rels->Relationship as $rel) {
                $id = (string) ($rel['Id'] ?? '');
                $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                if ($id !== '' && $target !== '') {
                    $relTargets[$id] = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                }
            }

            $layoutMeta = SpaTableauxBSheet::computeLayoutMeta();
            $spaColBreak = 2 + count(SpaReferentiel::regions());
            $tableauxColBreak = max(1, ((int) ($layoutMeta['rightStartCol'] ?? 14)) - 1);

            $sheetBreaks = [
                'SPA' => [$spaColBreak],
                'Tableaux ' => [$tableauxColBreak],
            ];

            $nsRel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            foreach ($workbook->sheets->sheet ?? [] as $sheet) {
                $name = (string) ($sheet['name'] ?? '');
                $rId = (string) ($sheet->attributes($nsRel)['id'] ?? '');
                if (! isset($sheetBreaks[$name], $relTargets[$rId])) {
                    continue;
                }

                $entryPath = $relTargets[$rId];
                $sheetXml = $zip->getFromName($entryPath);
                if ($sheetXml === false) {
                    continue;
                }

                $cols = array_values(array_filter(array_unique($sheetBreaks[$name]), fn ($c) => $c > 0));
                if (empty($cols)) {
                    continue;
                }

                $brkNodes = '';
                foreach ($cols as $colIdx) {
                    $brkNodes .= sprintf('<brk id="%d" max="1048575" man="1"/>', $colIdx);
                }
                $count = count($cols);
                $colBreaksXml = sprintf('<colBreaks count="%d" manualBreakCount="%d">%s</colBreaks>', $count, $count, $brkNodes);

                $cleaned = preg_replace('/<colBreaks\b[^>]*>.*?<\/colBreaks>|<colBreaks\b[^>]*\/>/', '', $sheetXml);
                $anchorPattern = '/(<(?:customProperties|cellWatches|ignoredErrors|smartTags|drawing|picture|oleObjects|controls|webPublishItems|tableParts|extLst)\b|<\/worksheet>)/';
                $updated = preg_replace($anchorPattern, $colBreaksXml . '$1', $cleaned, 1);

                if (is_string($updated) && $updated !== '') {
                    $zip->addFromString($entryPath, $updated);
                }
            }
        } finally {
            $zip->close();
        }
    }
}
