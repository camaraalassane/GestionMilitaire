<?php

namespace App\Exports\Sheets;

use App\Support\SpaReferentiel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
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
     * Géométrie exacte de la grille 2x2 (identique à DECEMBRE 2026.xls) :
     * - Ligne 1 : Titre I. LA SITUATION...
     * - Ligne 2 : TABLEAU "B" / "B2" / "B1" / "B3"
     * - Ligne 3 : Ligne séparatrice vide
     * - Ligne 4 : GRADE + unités
     * - Lignes 5..23 : 19 grades
     * - Ligne 24 : TOTAL
     *
     * @return array{blocks: array<int, array<string, mixed>>, rightStartCol: int, bottomStartRow: int, totalCols: int, totalRows: int}
     */
    public static function computeLayoutMeta(): array
    {
        $def = SpaReferentiel::tableauxUnites();
        $gradesCount = count(SpaReferentiel::GRADES_MILITAIRES_SPA);
        $blockHeight = 4 + $gradesCount + 1; // 24 lignes (L1..L24)

        $leftCols = max(1 + count($def['B'] ?? []), 1 + count($def['B1'] ?? []));
        $rightStartCol = $leftCols + 1; // Colonne N quand B fait A..M
        $rightCols = max(1 + count($def['B2'] ?? []), 1 + count($def['B3'] ?? []));

        $bottomStartRow = $blockHeight + 3; // Ligne 27 (2 lignes vides L25..L26 entre haut et bas)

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
        $meta = self::computeLayoutMeta();

        $grid = array_fill(1, $meta['totalRows'], array_fill(1, $meta['totalCols'], ''));

        foreach ($meta['blocks'] as $b) {
            $r0 = $b['startRow'];
            $c0 = $b['startCol'];
            $key = $b['key'];
            $unites = $b['unites'];

            $grid[$r0][$c0] = "I. LA SITUATION DE PRISE D'ARMES DU MOIS DE {$this->moisLabel}";
            $grid[$r0 + 1][$c0] = "TABLEAU \"{$b['title']}\"";
            // $r0 + 2 reste vide comme dans DECEMBRE 2026.xls
            $grid[$r0 + 3][$c0] = 'GRADE';

            foreach ($unites as $uIdx => $uName) {
                $grid[$r0 + 3][$c0 + 1 + $uIdx] = $uName;
            }

            foreach ($grades as $gIdx => $g) {
                $rowIdx = $r0 + 4 + $gIdx;
                $grid[$rowIdx][$c0] = $g;
                foreach ($unites as $uIdx => $uName) {
                    $val = (int) ($rowsData[$key][$g][$uName] ?? 0);
                    $grid[$rowIdx][$c0 + 1 + $uIdx] = $val > 0 ? $val : '';
                }
            }

            $totRowIdx = $r0 + 4 + count($grades);
            $grid[$totRowIdx][$c0] = 'TOTAL';
            foreach ($unites as $uIdx => $uName) {
                $grid[$totRowIdx][$c0 + 1 + $uIdx] = (int) ($totaux[$key][$uName] ?? 0);
            }
        }

        $out = [];
        foreach ($grid as $row) {
            $out[] = array_values($row);
        }

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        $gradesCount = count(SpaReferentiel::GRADES_MILITAIRES_SPA);
        $meta = self::computeLayoutMeta();
        $lastColAll = Coordinate::stringFromColumnIndex($meta['totalCols']);
        $sheet->getStyle("A1:{$lastColAll}{$meta['totalRows']}")->getFont()->setName('Times New Roman')->setSize(10);

        foreach ($meta['blocks'] as $b) {
            $r0 = $b['startRow'];
            $c0 = $b['startCol'];
            $unites = $b['unites'];
            $colCount = 1 + count($unites);
            $cStart = Coordinate::stringFromColumnIndex($c0);
            $cDataStart = Coordinate::stringFromColumnIndex($c0 + 1);
            $cEnd = Coordinate::stringFromColumnIndex($c0 + $colCount - 1);
            $rSpacer = $r0 + 2;
            $rHeader = $r0 + 3;
            $rDataStart = $r0 + 4;
            $rTotal = $r0 + 4 + $gradesCount;

            // Titres : fond blanc, sans bordure, centrés et gras
            $sheet->mergeCells("{$cStart}{$r0}:{$cEnd}{$r0}");
            $sheet->mergeCells("{$cStart}" . ($r0 + 1) . ":{$cEnd}" . ($r0 + 1));
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}" . ($r0 + 1))->getFont()->setBold(true)->setSize(11);
            $sheet->getStyle("{$cStart}{$r0}:{$cEnd}" . ($r0 + 1))
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // Tableau encadré uniquement de rHeader (L4) à rTotal (L24), fond blanc
            $sheet->getStyle("{$cStart}{$rHeader}:{$cEnd}{$rHeader}")->getFont()->setBold(true);
            $sheet->getStyle("{$cStart}{$rHeader}:{$cEnd}{$rHeader}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("{$cStart}{$rHeader}:{$cEnd}{$rTotal}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("{$cStart}{$rHeader}:{$cEnd}{$rTotal}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // Colonne GRADE en gras, valeurs numériques au format "00"
            $sheet->getStyle("{$cStart}{$rDataStart}:{$cStart}{$rTotal}")->getFont()->setBold(true);
            if (count($unites) > 0) {
                $sheet->getStyle("{$cDataStart}{$rDataStart}:{$cEnd}{$rTotal}")->getNumberFormat()->setFormatCode('00');
            }
            $sheet->getStyle("{$cStart}{$rTotal}:{$cEnd}{$rTotal}")->getFont()->setBold(true);

            // Hauteurs exactes
            $sheet->getRowDimension($r0)->setRowHeight(18);
            $sheet->getRowDimension($r0 + 1)->setRowHeight(17);
            $sheet->getRowDimension($rSpacer)->setRowHeight(8);
            $sheet->getRowDimension($rHeader)->setRowHeight(42);
            for ($r = $rDataStart; $r <= $rTotal; $r++) {
                $sheet->getRowDimension($r)->setRowHeight(15);
            }

            // Largeurs de colonnes ajustées pour garder PRESIDENCE / PRIMATURE sur 1 ligne tout en tenant sur 2 pages Paysage
            $sheet->getColumnDimension($cStart)->setWidth(8.5);
            foreach ($unites as $uIdx => $uName) {
                $colLetter = Coordinate::stringFromColumnIndex($c0 + 1 + $uIdx);
                $len = mb_strlen($uName);
                $width = match (true) {
                    str_contains($uName, 'PRESIDENCE') || $len >= 18 => 14.5,
                    str_contains($uName, 'PRIMATURE') => 13.0,
                    $len >= 13 => 12.5,
                    $len >= 10 => 11.0,
                    default => 8.5,
                };
                $existing = $sheet->getColumnDimension($colLetter)->getWidth();
                if ($existing < $width) {
                    $sheet->getColumnDimension($colLetter)->setWidth($width);
                }
            }
        }

        // Bordure noire épaisse entre les tableaux de gauche (B, B1) et ceux de droite (B2, B3)
        $sepLeftCol = Coordinate::stringFromColumnIndex($meta['rightStartCol'] - 1);
        $sepRightCol = Coordinate::stringFromColumnIndex($meta['rightStartCol']);
        $topEndRow = 4 + $gradesCount;
        $bottomStartRow = $meta['bottomStartRow'];
        $bottomEndRow = $meta['totalRows'];

        foreach ([
            [1, $topEndRow],
            [$bottomStartRow, $bottomEndRow],
        ] as [$rFrom, $rTo]) {
            $sheet->getStyle("{$sepLeftCol}{$rFrom}:{$sepLeftCol}{$rTo}")
                ->getBorders()
                ->getRight()
                ->setBorderStyle(Border::BORDER_THICK)
                ->getColor()
                ->setRGB('000000');

            $sheet->getStyle("{$sepRightCol}{$rFrom}:{$sepRightCol}{$rTo}")
                ->getBorders()
                ->getLeft()
                ->setBorderStyle(Border::BORDER_THICK)
                ->getColor()
                ->setRGB('000000');
        }

        // Mise en page A4 Paysage en vue Normale (évite le repli Portrait du Mode Protégé Excel) : 4 pages (B, B2, B1, B3)
        $sheet->getPageMargins()->setTop(0.35)->setBottom(0.35)->setLeft(0.3)->setRight(0.3);
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(2)
            ->setFitToHeight(2);

        $sheet->setBreak('A' . ($meta['bottomStartRow'] - 1), Worksheet::BREAK_ROW);
        $sheet->setSelectedCell('A1');

        return [];
    }
}
