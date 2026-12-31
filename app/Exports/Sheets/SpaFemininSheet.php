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

class SpaFemininSheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private array $feminin,
        private string $moisLabel
    ) {
    }

    public function title(): string
    {
        return 'ETAT PERSONNEL FEMININ';
    }

    public function array(): array
    {
        $regions = SpaReferentiel::regions();
        $grades = SpaReferentiel::GRADES_MILITAIRES_SPA;
        $rowsData = $this->feminin['rows'] ?? [];
        $totaux = $this->feminin['totaux'] ?? [];

        $rows = [];
        $rows[] = array_merge(["II. L'ETAT DE REPARTITION DU PERSONNEL FEMININ PAR REGIONS MILITAIRES"], array_fill(0, 9, ''));
        $rows[] = array_merge(["MOIS DE {$this->moisLabel}"], array_fill(0, 9, ''));
        $rows[] = array_fill(0, 10, '');
        $rows[] = array_merge(['Grade', 'Total'], $regions);

        foreach ($grades as $g) {
            $rData = $rowsData[$g] ?? [];
            $line = [$g, (int) ($rData['total'] ?? 0)];
            foreach ($regions as $r) {
                $val = (int) ($rData[$r] ?? 0);
                $line[] = $val > 0 ? $val : '';
            }
            $rows[] = $line;
        }

        $totLine = ['TOTAL', (int) ($totaux['total'] ?? 0)];
        foreach ($regions as $r) {
            $totLine[] = (int) ($totaux[$r] ?? 0);
        }
        $rows[] = $totLine;

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A1:J24')->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle('A1:J2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1:J2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('A4:J4')->getFont()->setBold(true);
        $sheet->getStyle('A4:J4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FCE7F3');
        $sheet->getStyle('A4:J24')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A4:J24')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A24:J24')->getFont()->setBold(true);

        $derniere = max(10, count(SpaReferentiel::regions()) + 2);
        foreach (range(1, $derniere) as $i) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setWidth(13);
        }

        return [];
    }
}
