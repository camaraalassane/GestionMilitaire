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
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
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

    /**
     * Retourne la géométrie de la grille 2x2 :
     * Haut gauche = B, Haut droite = B2, Bas gauche = B1, Bas droite = B3.
     *
     * @return array{blocks: array<int, array<string, mixed>>, rightStartCol: int, bottomStartRow: int, totalCols: int, totalRows: int}
     */
    private function getLayoutMeta(): array
    {
        $def = SpaReferentiel::tableauxUnites();
        $gradesCount = count(SpaReferentiel::GRADES_MILITAIRES_SPA);
        $blockHeight = 3 + $gradesCount + 1; // L1 titre, L2 TABLEAU "...", L3 GRADE+unités, grades, TOTAL

        $leftCols = max(1 + count($def['B'] ?? []), 1 + count($def['B1'] ?? []));
        $rightStartCol = $leftCols + 1; // Directement après B/B1 (ex. col N quand B fait A..M)
        $rightCols = max(1 + count($def['B2'] ?? []), 1 + count($def['B3'] ?? []));

        $bottomStartRow = $blockHeight + 3; // 2 lignes vides entre haut (B/B2) et bas (B1/B3)

        return [
            'rightStartCol' => $rightStartCol,
            'bottomStartRow' => $bottomStartRow,
            'totalCols' => $leftCols + $rightCols,
            'totalRows' => $bottomStartRow + $blockHeight - 1,
            'blocks' => [
                ['key' => 'B', 'title' => 'B', 'startRow' => 1, 'startCol' => 1, 'unites' => $def['B'] ?? []],
                ['key' => 'B2', 'title' => 'B2', 'startRow' => 1, 'startCol' => $rightStartCol, 'unites' => $def['B2'] ?? []],
                ['key' => 'B1', 'title' => 'B1', 'startRow' => $bottomStartRow, 'startCol' => 1, 'unites' => $def['B1'] ?? []],
                ['key' => 'B3', 'title' => 'B3', 'startRow' => $bottomStartRow, 'startCol' => $rightStartCol, 'unites' => $def['B3'] ?? []],
            ],
        ];
    }

    public function array(): array
    {
        $grades = SpaReferentiel::GRADES_MILITAIRES_SPA;
        $rowsData = $this->tableauxB['rows'] ?? [];
        $totaux = $this->tableauxB['totaux'] ?? [];
        $meta = $this->getLayoutMeta();

        $grid = array_fill(1, $meta['totalRows'], array_fill(1, $meta['totalCols'], ''));

        foreach ($meta['blocks'] as $b) {
            $r0 = $b['startRow'];
            $c0 = $b['startCol'];
            $key = $b['key'];
            $unites = $b['unites'];

            $grid[$r0][$c0] = "I. LA SITUATION DE PRISE D'ARMES DU MOIS DE {$this->moisLabel}";
            $grid[$r0 + 1][$c0] = "TABLEAU \"{$b['title']}\"";
            $grid[$r0 + 2][$c0] = 'GRADE';

            foreach ($unites as $uIdx => $uName) {
                $grid[$r0 + 2][$c0 + 1 + $uIdx] = $uName;
            }

            foreach ($grades as $gIdx => $g) {
                $rowIdx = $r0 + 3 + $gIdx;
                $grid[$rowIdx][$c0] = $g;
                foreach ($unites as $uIdx => $uName) {
                    $val = (int) ($rowsData[$key][$g][$uName] ?? 0);
                    $grid[$rowIdx][$c0 + 1 + $uIdx] = $val > 0 ? $val : '';
                }
            }

            $totRowIdx = $r0 + 3 + count($grades);
            $grid[$totRowIdx][$c0] = 'TOTAL';
            foreach ($unites as $uIdx => $uName) {
                $grid[$totRowIdx][$c0 + 1 + $uIdx] = (int) ($totaux[$key][$uName] ?? 0);
            }
        }

        // Convertit les index 1-based en tableau 0-based pour FromArray
        $out = [];
        foreach ($grid as $row) {
            $out[] = array_values($row);
        }

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        $gradesCount = count(SpaReferentiel::GRADES_MILITAIRES_SPA);
        $meta = $this->getLayoutMeta();
        $lastColAll = Coordinate::stringFromColumnIndex($meta['totalCols']);
        $sheet->getStyle("A1:{$lastColAll}{$meta['totalRows']}")->getFont()->setName('Times New Roman')->setSize(10);

        // Largeurs par défaut pour toutes les colonnes gauche & droite
        foreach ($meta['blocks'] as $b) {
            $r0 = $b['startRow'];
            $c0 = $b['startCol'];
            $unites = $b['unites'];
            $colCount = 1 + count($unites);
            $cStart = Coordinate::stringFromColumnIndex($c0);
            $cDataStart = Coordinate::stringFromColumnIndex($c0 + 1);
            $cEnd = Coordinate::stringFromColumnIndex($c0 + $colCount - 1);
            $rHeader = $r0 + 2;
            $rDataStart = $r0 + 3;
            $rTotal = $r0 + 3 + $gradesCount;

            // Fusions titres
            $sheet->mergeCells("{$cStart}{$r0}:{$cEnd}{$r0}");
            $sheet->mergeCells("{$cStart}" . ($r0 + 1) . ":{$cEnd}" . ($r0 + 1));

            // Titres et en-têtes fond gris #D9D9D9 + bordures
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}{$rHeader}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}{$rHeader}")->getFont()->setBold(true);
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}" . ($r0 + 1))->getFont()->setSize(11);
            $sheet->getStyle("{$cStart}{$rHeader}:{$cEnd}{$rHeader}")->getAlignment()->setWrapText(true);

            // Toutes les cellules du bloc uniquement (aucune bordure sur colonnes vides hors bloc)
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}{$rTotal}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}{$rTotal}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

            // Colonne GRADE en gras + nombres au format "00"
            $sheet->getStyle("{$cStart}{$rDataStart}:{$cStart}{$rTotal}")->getFont()->setBold(true);
            if (count($unites) > 0) {
                $sheet->getStyle("{$cDataStart}{$rDataStart}:{$cEnd}{$rTotal}")->getNumberFormat()->setFormatCode('00');
            }

            // Ligne TOTAL en gras + fond gris léger
            $sheet->getStyle("{$cStart}{$rTotal}:{$cEnd}{$rTotal}")->getFont()->setBold(true);
            $sheet->getStyle("{$cStart}{$rTotal}:{$cEnd}{$rTotal}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');

            // Hauteurs de lignes du bloc
            $sheet->getRowDimension($r0)->setRowHeight(19);
            $sheet->getRowDimension($r0 + 1)->setRowHeight(18);
            $sheet->getRowDimension($rHeader)->setRowHeight(36);
            for ($r = $rDataStart; $r <= $rTotal; $r++) {
                $sheet->getRowDimension($r)->setRowHeight(15.5);
            }

            // Largeurs adaptées par colonne (GRADE = 10, unités = selon longueur libellé)
            $sheet->getColumnDimension($cStart)->setWidth(10);
            foreach ($unites as $uIdx => $uName) {
                $colLetter = Coordinate::stringFromColumnIndex($c0 + 1 + $uIdx);
                $len = mb_strlen($uName);
                $width = $len >= 18 ? 13.5 : ($len >= 10 ? 11.5 : 9.5);
                $existing = $sheet->getColumnDimension($colLetter)->getWidth();
                if ($existing < $width) {
                    $sheet->getColumnDimension($colLetter)->setWidth($width);
                }
            }
        }

        // Mise en page paysage A4 : grille 2x2 (B / B2 en haut, B1 / B3 en bas)
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(2)
            ->setFitToHeight(2);

        $sheet->setBreak('A' . ($meta['bottomStartRow'] - 1), Worksheet::BREAK_ROW);

        return [];
    }
}
