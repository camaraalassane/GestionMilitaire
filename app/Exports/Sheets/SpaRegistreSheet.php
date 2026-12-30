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

class SpaRegistreSheet implements FromArray, WithTitle, WithStyles
{
    public function __construct(
        private string $sheetTitle,
        private string $mainHeading,
        private string $subHeading,
        private array $headers,
        private array $rows
    ) {
    }

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    public function array(): array
    {
        $nbCols = count($this->headers);
        $out = [];
        $out[] = array_merge([$this->mainHeading], array_fill(0, max(0, $nbCols - 1), ''));
        $out[] = array_merge([$this->subHeading], array_fill(0, max(0, $nbCols - 1), ''));
        $out[] = array_fill(0, $nbCols, '');
        $out[] = $this->headers;

        if (empty($this->rows)) {
            $out[] = array_merge(['NEANT'], array_fill(0, max(0, $nbCols - 1), ''));
        } else {
            foreach ($this->rows as $r) {
                $out[] = $r;
            }
        }

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        $nbCols = count($this->headers);
        $lastCol = Coordinate::stringFromColumnIndex($nbCols);
        $nbRows = max(5, count($this->rows) + 4);

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");

        $sheet->getStyle("A1:{$lastCol}{$nbRows}")->getFont()->setName('Times New Roman')->setSize(9);
        $sheet->getStyle("A1:{$lastCol}2")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A1:{$lastCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->getStyle("A4:{$lastCol}4")->getFont()->setBold(true);
        $sheet->getStyle("A4:{$lastCol}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle("A4:{$lastCol}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

        $sheet->getStyle("A4:{$lastCol}{$nbRows}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A4:{$lastCol}{$nbRows}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        if (empty($this->rows)) {
            $sheet->mergeCells("A5:{$lastCol}5");
            $sheet->getStyle('A5')->getFont()->setBold(true);
            $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        for ($c = 1; $c <= $nbCols; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setWidth($c === 1 ? 8 : 18);
        }

        return [];
    }
}
