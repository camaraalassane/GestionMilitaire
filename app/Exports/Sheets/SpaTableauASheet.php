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

class SpaTableauASheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private array $tableauA,
        private string $moisLabel
    ) {
    }

    public function title(): string
    {
        return 'SPA';
    }

    public function array(): array
    {
        $regions = SpaReferentiel::regions();
        $grades = SpaReferentiel::GRADES_SPA;
        $rowsData = $this->tableauA['rows'] ?? [];
        $totaux = $this->tableauA['totaux'] ?? [];
        $recap = $this->tableauA['recapitulatif'] ?? [];

        $regionCount = count($regions);
        $tableCols = 2 + $regionCount; // A = Grade, B = Effectif Total, C.. = Régions

        // Ligne 1 : Titre général | Ligne 2 : TABLEAU "A" | Ligne 3 : En-tête (sans ligne vide entre les deux)
        $rows = [];
        $rows[] = array_merge(["I. LA SITUATION DE PRISE D'ARMES DU MOIS DE {$this->moisLabel}"], array_fill(0, $tableCols - 1, ''));
        $rows[] = array_merge(['TABLEAU "A"'], array_fill(0, $tableCols - 1, ''));
        $rows[] = array_merge(['Grade', 'Effectif Total'], $regions);

        foreach ($grades as $idx => $g) {
            $rowData = $rowsData[$g] ?? [];
            $totalGrade = (int) ($rowData['total'] ?? 0);
            $line = [
                $g,
                $totalGrade > 0 ? $totalGrade : '',
            ];
            foreach ($regions as $r) {
                $val = (int) ($rowData[$r] ?? 0);
                $line[] = $val > 0 ? $val : '';
            }

            // 2 colonnes vides avant RECAPITULATIF (colonnes M..N pour 8 régions, lignes 5 à 10)
            $line[] = '';
            $line[] = '';

            if ($idx === 1) {
                $line[] = 'RECAPITULATIF';
                $line[] = '';
            } elseif ($idx === 2) {
                $line[] = 'OFF';
                $line[] = (int) ($recap['OFF'] ?? 0);
            } elseif ($idx === 3) {
                $line[] = 'S/OFF';
                $line[] = (int) ($recap['S/OFF'] ?? 0);
            } elseif ($idx === 4) {
                $line[] = 'MDR';
                $line[] = (int) ($recap['MDR'] ?? 0);
            } elseif ($idx === 5) {
                $line[] = 'Civil';
                $line[] = (int) ($recap['Civil'] ?? 0);
            } elseif ($idx === 6) {
                $line[] = 'TOTAL';
                $line[] = (int) ($recap['TOTAL'] ?? 0);
            }

            $rows[] = $line;
        }

        // Ligne TOTAL (ligne 24 pour 20 grades)
        $totalLine = ['TOTAL', (int) ($totaux['total'] ?? 0)];
        foreach ($regions as $r) {
            $totalLine[] = (int) ($totaux[$r] ?? 0);
        }
        $rows[] = $totalLine;

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $regions = SpaReferentiel::regions();
        $gradesCount = count(SpaReferentiel::GRADES_SPA);
        $lastTableColIdx = 2 + count($regions);
        $lastTableCol = Coordinate::stringFromColumnIndex($lastTableColIdx);
        $lastRow = 3 + $gradesCount + 1; // L1 titre, L2 TABLEAU "A", L3 en-tête, L4..23 grades, L24 TOTAL

        $recapCol1 = Coordinate::stringFromColumnIndex($lastTableColIdx + 3); // M pour 8 régions
        $recapCol2 = Coordinate::stringFromColumnIndex($lastTableColIdx + 4); // N pour 8 régions

        $sheet->mergeCells("A1:{$lastTableCol}1");
        $sheet->mergeCells("A2:{$lastTableCol}2");
        $sheet->mergeCells("{$recapCol1}5:{$recapCol2}5");

        $sheet->getStyle("A1:{$recapCol2}{$lastRow}")->getFont()->setName('Times New Roman')->setSize(10);

        // Titre et sous-titre
        $sheet->getStyle("A1:{$lastTableCol}1")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A1:{$lastTableCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A2:{$lastTableCol}2")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A2:{$lastTableCol}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("A2:{$lastTableCol}2")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // En-tête du tableau A (ligne 3)
        $sheet->getStyle("A3:{$lastTableCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastTableCol}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("A3:{$lastTableCol}3")->getAlignment()->setWrapText(true);

        // Corps du tableau A (lignes 3 à 24)
        $sheet->getStyle("A3:{$lastTableCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A3:{$lastTableCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A4:A{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("B4:{$lastTableCol}{$lastRow}")->getNumberFormat()->setFormatCode('00');

        // Ligne TOTAL (ligne 24)
        $sheet->getStyle("A{$lastRow}:{$lastTableCol}{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$lastRow}:{$lastTableCol}{$lastRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');

        // Hauteurs de lignes
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(24);
        for ($r = 4; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(16);
        }

        // Bloc RECAPITULATIF (M5:N10)
        $sheet->getStyle("{$recapCol1}5:{$recapCol2}10")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("{$recapCol1}5:{$recapCol2}5")->getFont()->setBold(true);
        $sheet->getStyle("{$recapCol1}5:{$recapCol2}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("{$recapCol1}5:{$recapCol2}5")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("{$recapCol1}6:{$recapCol1}10")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("{$recapCol2}6:{$recapCol2}10")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("{$recapCol2}6:{$recapCol2}10")->getNumberFormat()->setFormatCode('00');
        $sheet->getStyle("{$recapCol1}10:{$recapCol2}10")->getFont()->setBold(true);

        // Largeurs de colonnes (aucun libellé tronqué)
        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(14);
        for ($c = 3; $c <= $lastTableColIdx; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(12.5);
        }
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($lastTableColIdx + 1))->setWidth(5);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($lastTableColIdx + 2))->setWidth(5);
        $sheet->getColumnDimension($recapCol1)->setWidth(15);
        $sheet->getColumnDimension($recapCol2)->setWidth(10);

        // Mise en page paysage A4 sans saut de colonne bogué sous PhpSpreadsheet
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(1);

        return [];
    }
}
