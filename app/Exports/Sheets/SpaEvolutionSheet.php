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

class SpaEvolutionSheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private array $evolution
    ) {
    }

    public function title(): string
    {
        return 'EVOLUTION ';
    }

    public function array(): array
    {
        $annee = $this->evolution['annee'] ?? now()->year;
        $moisList = $this->evolution['mois'] ?? [];
        $grades = SpaReferentiel::GRADES_SPA;

        $totalCols = 1 + (count($moisList) * 4);
        $rows = [];
        $rows[] = array_merge(["VII. LE TABLEAU D'EVOLUTION DES EFFECTIFS"], array_fill(0, max(0, $totalCols - 1), ''));
        $rows[] = array_merge(["Période : Janvier à Décembre {$annee} (Pertes : Décès & Radiation)"], array_fill(0, max(0, $totalCols - 1), ''));
        $rows[] = array_fill(0, $totalCols, '');

        $h1 = ['Grade'];
        $h2 = [''];
        foreach ($moisList as $m) {
            $h1[] = $m['label'];
            $h1[] = '';
            $h1[] = '';
            $h1[] = '';

            $h2[] = 'Effectif Initial';
            $h2[] = 'Gain';
            $h2[] = 'Perte';
            $h2[] = 'Total';
        }
        $rows[] = $h1;
        $rows[] = $h2;

        foreach ($grades as $g) {
            $line = [$g];
            foreach ($moisList as $m) {
                $r = $m['rows'][$g] ?? ['initial' => 0, 'gain' => 0, 'perte' => 0, 'total' => 0];
                $line[] = (int) $r['initial'];
                $line[] = $r['gain'] > 0 ? (int) $r['gain'] : '';
                $line[] = $r['perte'] > 0 ? (int) $r['perte'] : '';
                $line[] = (int) $r['total'];
            }
            $rows[] = $line;
        }

        $totLine = ['TOTAL'];
        foreach ($moisList as $m) {
            $t = $m['totaux'] ?? ['initial' => 0, 'gain' => 0, 'perte' => 0, 'total' => 0];
            $totLine[] = (int) $t['initial'];
            $totLine[] = (int) $t['gain'];
            $totLine[] = (int) $t['perte'];
            $totLine[] = (int) $t['total'];
        }
        $rows[] = $totLine;

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $moisCount = count($this->evolution['mois'] ?? []);
        $totalCols = 1 + ($moisCount * 4);
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $lastRow = 5 + count(SpaReferentiel::GRADES_SPA) + 1;

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->mergeCells('A4:A5');

        $colIdx = 2;
        for ($i = 0; $i < $moisCount; $i++) {
            $c1 = Coordinate::stringFromColumnIndex($colIdx);
            $c2 = Coordinate::stringFromColumnIndex($colIdx + 3);
            $sheet->mergeCells("{$c1}4:{$c2}4");
            $colIdx += 4;
        }

        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getFont()->setName('Times New Roman')->setSize(9);
        $sheet->getStyle("A1:{$lastCol}2")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A1:{$lastCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("A4:{$lastCol}5")->getFont()->setBold(true);
        $sheet->getStyle("A4:{$lastCol}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setWidth(12);
        for ($c = 2; $c <= $totalCols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(11);
        }

        return [];
    }
}
