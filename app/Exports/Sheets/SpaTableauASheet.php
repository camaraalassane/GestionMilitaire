<?php

namespace App\Exports\Sheets;

use App\Support\SpaReferentiel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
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

        $rows = [];
        $rows[] = array_merge(["I. LA SITUATION DE PRISE D'ARMES DU MOIS DE {$this->moisLabel}"], array_fill(0, 9, ''));
        $rows[] = array_merge(['TABLEAU "A"'], array_fill(0, 9, ''));
        $rows[] = array_fill(0, 10, '');

        $rows[] = array_merge(['Grade', 'Effectif Total'], $regions, ['', '', '', '']);

        foreach ($grades as $idx => $g) {
            $rowData = $rowsData[$g] ?? [];
            $line = [
                $g,
                (int) ($rowData['total'] ?? 0),
            ];
            foreach ($regions as $r) {
                $val = (int) ($rowData[$r] ?? 0);
                $line[] = $val > 0 ? $val : '';
            }
            $line[] = '';
            $line[] = '';

            // Bloc RECAPITULATIF sur les colonnes M..N (lignes 5 à 10)
            if ($idx === 0) {
                $line[] = 'RECAPITULATIF';
                $line[] = '';
            } elseif ($idx === 1) {
                $line[] = 'OFF';
                $line[] = (int) ($recap['OFF'] ?? 0);
            } elseif ($idx === 2) {
                $line[] = 'S/OFF';
                $line[] = (int) ($recap['S/OFF'] ?? 0);
            } elseif ($idx === 3) {
                $line[] = 'MDR';
                $line[] = (int) ($recap['MDR'] ?? 0);
            } elseif ($idx === 4) {
                $line[] = 'Civil';
                $line[] = (int) ($recap['Civil'] ?? 0);
            } elseif ($idx === 5) {
                $line[] = 'TOTAL';
                $line[] = (int) ($recap['TOTAL'] ?? 0);
            }

            $rows[] = $line;
        }

        // Ligne TOTAL
        $totalLine = ['TOTAL', (int) ($totaux['total'] ?? 0)];
        foreach ($regions as $r) {
            $totalLine[] = (int) ($totaux[$r] ?? 0);
        }
        $rows[] = $totalLine;

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->mergeCells('A3:J3');
        $sheet->mergeCells('M5:N5');

        $sheet->getStyle('A1:N26')->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle('A1:J2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1:J2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('A4:J4')->getFont()->setBold(true);
        $sheet->getStyle('A4:J4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle('A4:J25')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A4:J25')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A25:J25')->getFont()->setBold(true);

        $sheet->getStyle('M5:N10')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('M5:N5')->getFont()->setBold(true);
        $sheet->getStyle('M10:N10')->getFont()->setBold(true);

        $derniere = max(14, count(SpaReferentiel::regions()) + 6);
        foreach (range(1, $derniere) as $i) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setWidth($col === 'A' ? 14 : 13);
        }

        return [];
    }
}
