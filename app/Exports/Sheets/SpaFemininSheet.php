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
        $colCount = 2 + count($regions);

        $rows = [];
        $rows[] = array_merge(["II. L'ETAT DE REPARTITION DU PERSONNEL FEMININ PAR REGIONS MILITAIRES"], array_fill(0, $colCount - 1, ''));
        $rows[] = array_merge(["MOIS DE {$this->moisLabel}"], array_fill(0, $colCount - 1, ''));
        $rows[] = array_merge(['Grade', 'Total'], $regions);

        foreach ($grades as $g) {
            $rData = $rowsData[$g] ?? [];
            $tot = (int) ($rData['total'] ?? 0);
            $line = [$g, $tot > 0 ? $tot : ''];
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
        $regions = SpaReferentiel::regions();
        $lastColIdx = 2 + count($regions);
        $lastCol = Coordinate::stringFromColumnIndex($lastColIdx);
        $lastRow = 3 + count(SpaReferentiel::GRADES_MILITAIRES_SPA) + 1;

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");

        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle("A1:{$lastCol}2")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A1:{$lastCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A2:{$lastCol}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("A2:{$lastCol}2")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("A3:{$lastCol}3")->getAlignment()->setWrapText(true);

        $sheet->getStyle("A3:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A3:{$lastCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A4:A{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("B4:{$lastCol}{$lastRow}")->getNumberFormat()->setFormatCode('00');

        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');

        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(24);
        for ($r = 4; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(16);
        }

        $sheet->getColumnDimension('A')->setWidth(11);
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(12.5);
        }

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(1);

        return [];
    }
}
