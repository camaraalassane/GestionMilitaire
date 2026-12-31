<?php

namespace App\Exports\Sheets;

use App\Support\SpaReferentiel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SpaTableauxBSheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private array $tableauxB,
        private string $moisLabel
    ) {
    }

    public function title(): string
    {
        return 'Tableaux ';
    }

    public function array(): array
    {
        $grades = SpaReferentiel::GRADES_MILITAIRES_SPA;
        $def = SpaReferentiel::tableauxUnites();
        $rowsData = $this->tableauxB['rows'] ?? [];
        $totaux = $this->tableauxB['totaux'] ?? [];

        $buildBlock = function (string $tabKey, string $titreTab) use ($grades, $def, $rowsData, $totaux): array {
            $unites = $def[$tabKey] ?? [];
            $block = [];
            $block[] = array_merge(["I. LA SITUATION DE PRISE D'ARMES DU MOIS DE {$this->moisLabel}"], array_fill(0, count($unites), ''));
            $block[] = array_merge(["TABLEAU \"{$titreTab}\""], array_fill(0, count($unites), ''));
            $block[] = array_merge(['GRADE'], $unites);

            foreach ($grades as $g) {
                $line = [$g];
                foreach ($unites as $u) {
                    $val = (int) ($rowsData[$tabKey][$g][$u] ?? 0);
                    $line[] = $val > 0 ? $val : '';
                }
                $block[] = $line;
            }

            $totLine = ['TOTAL'];
            foreach ($unites as $u) {
                $totLine[] = (int) ($totaux[$tabKey][$u] ?? 0);
            }
            $block[] = $totLine;
            $block[] = [''];

            return $block;
        };

        return array_merge(
            $buildBlock('B', 'B'),
            $buildBlock('B2', 'B2'),
            $buildBlock('B1', 'B1'),
            $buildBlock('B3', 'B3')
        );
    }

    public function styles(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$highestCol}{$highestRow}")->getFont()->setName('Times New Roman')->setSize(9);

        $colCount = Coordinate::columnIndexFromString($highestCol);
        $sheet->getColumnDimension('A')->setWidth(12);
        for ($c = 2; $c <= $colCount; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(15);
        }

        // Mettre en gras les titres, en-têtes GRADE et lignes TOTAL
        for ($r = 1; $r <= $highestRow; $r++) {
            $valA = (string) $sheet->getCell("A{$r}")->getValue();
            if (str_starts_with($valA, 'I. ') || str_starts_with($valA, 'TABLEAU')) {
                $sheet->getStyle("A{$r}")->getFont()->setBold(true)->setSize(11);
            } elseif ($valA === 'GRADE' || $valA === 'TOTAL') {
                $sheet->getStyle("A{$r}:{$highestCol}{$r}")->getFont()->setBold(true);
                $sheet->getStyle("A{$r}:{$highestCol}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
                if ($valA === 'GRADE') {
                    $sheet->getStyle("A{$r}:{$highestCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
                }
            }
            if ($valA !== '' && !str_starts_with($valA, 'I. ') && !str_starts_with($valA, 'TABLEAU')) {
                $sheet->getStyle("A{$r}:{$highestCol}{$r}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            }
        }

        return [];
    }
}
