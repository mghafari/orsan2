<?php

namespace App\Exports\Sheets\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait StylesOrsanSheet
{
    protected function colLetter(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    protected function applyBaseSheetSetup(Worksheet $sheet, string $lastCol, int $lastRow): void
    {
        $sheet->setRightToLeft(true);
        $sheet->setShowGridlines(true);

        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
            'font' => [
                'name' => 'Tahoma',
                'size' => 10,
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    protected function styleBannerTitle(Worksheet $sheet, string $range, string $bgHex = '143D2B'): void
    {
        $sheet->mergeCells($range);
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 12,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $bgHex],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(28);
    }

    protected function styleSectionBar(Worksheet $sheet, string $range, string $bgHex = 'EFEBE9', string $textHex = '4E342E'): void
    {
        $sheet->mergeCells($range);
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 10.5,
                'color' => ['rgb' => $textHex],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $bgHex],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    protected function styleTableHeader(Worksheet $sheet, string $range, string $bgHex = '143D2B'): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 9.5,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $bgHex],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);

        $row = (int) preg_replace('/\D/', '', explode(':', $range)[0]);
        $sheet->getRowDimension($row)->setRowHeight(25);
    }

    protected function styleTableBody(Worksheet $sheet, string $range, ?int $totalRow = null): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        if ($totalRow !== null) {
            [$startPart, $endPart] = explode(':', $range);
            $startCol = preg_replace('/\d/', '', $startPart);
            $endCol   = preg_replace('/\d/', '', $endPart);

            $totalRange = "{$startCol}{$totalRow}:{$endCol}{$totalRow}";
            $sheet->getStyle($totalRange)->applyFromArray([
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => '143D2B'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E8F5E9'],
                ],
            ]);
        }
    }
}
