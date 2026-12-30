<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SpaVariationSheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private array $variation,
        private array $evolution
    ) {
    }

    public function title(): string
    {
        return 'TABLEAU DE VARIATION';
    }

    public function array(): array
    {
        $annee = $this->evolution['annee'] ?? now()->year;
        $moisList = $this->evolution['mois'] ?? [];

        $headers = ['Catégories', "Effectif initial ({$annee})", 'Gain', 'Perte (Décès & Radiation)'];
        foreach ($moisList as $m) {
            $headers[] = 'Effectif ' . $m['label_court'] . " {$annee}";
        }
        $headers[] = 'Taux de variation (%)';

        $rows = [];
        $rows[] = ['IX. TABLEAU DE VARIATION DES EFFECTIFS - ANNÉE ' . $annee];
        $rows[] = $headers;

        foreach ($this->variation as $row) {
            $line = [
                $row['categorie'],
                (int) $row['initial_janvier'],
                (int) $row['gain'],
                (int) $row['perte'],
            ];
            foreach ($moisList as $m) {
                $line[] = (int) ($row['par_mois'][$m['mois']] ?? 0);
            }
            $line[] = number_format((float) $row['taux_variation'], 2, '.', '') . '%';
            $rows[] = $line;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = $sheet->getHighestColumn();
        $lastRow = $sheet->getHighestRow();

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("A2:{$lastCol}2")->getFont()->setBold(true);
        $sheet->getStyle("A2:{$lastCol}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle("A2:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("B2:{$lastCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFont()->setBold(true);

        $colCount = Coordinate::columnIndexFromString($lastCol);
        $sheet->getColumnDimension('A')->setWidth(20);
        for ($c = 2; $c <= $colCount; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(15);
        }

        return [];
    }
}
