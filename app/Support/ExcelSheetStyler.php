<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelSheetStyler
{
    public const HEADER_COLOR = '0F766E';

    public const ZEBRA_COLOR = 'F3F4F6';

    public const BORDER_COLOR = 'D1D5DB';

    /**
     * Build a styled workbook: title block, colored header, bordered zebra rows, frozen header.
     *
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     * @param  list<string>  $subtitles
     */
    public static function build(string $title, array $subtitles, array $headers, array $rows, string $sheetName = 'Data'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31));

        $columnCount = max(1, count($headers));
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);

        $sheet->setCellValue('A1', $title);
        // Excel treats a merge of a single cell as a corrupt file.
        if ($columnCount > 1) {
            $sheet->mergeCells("A1:{$lastColumn}1");
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $currentRow = 2;
        foreach ($subtitles as $subtitle) {
            $sheet->setCellValue("A{$currentRow}", $subtitle);
            if ($columnCount > 1) {
                $sheet->mergeCells("A{$currentRow}:{$lastColumn}{$currentRow}");
            }
            $sheet->getStyle("A{$currentRow}")->getFont()->getColor()->setRGB('6B7280');
            $currentRow++;
        }

        $headerRow = $currentRow + 1;
        foreach ($headers as $index => $header) {
            $sheet->setCellValueExplicit([$index + 1, $headerRow], (string) $header, DataType::TYPE_STRING);
        }

        $headerRange = "A{$headerRow}:{$lastColumn}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_COLOR]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $rowNumber = $headerRow;
        foreach ($rows as $row) {
            $rowNumber++;
            foreach (array_values($row) as $index => $value) {
                $sheet->setCellValueExplicit([$index + 1, $rowNumber], (string) ($value ?? ''), DataType::TYPE_STRING);
            }
            if (($rowNumber - $headerRow) % 2 === 0) {
                $sheet->getStyle("A{$rowNumber}:{$lastColumn}{$rowNumber}")
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA_COLOR);
            }
        }

        $tableRange = "A{$headerRow}:{$lastColumn}{$rowNumber}";
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BORDER_COLOR);
        $sheet->getStyle($tableRange)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

        foreach (range(1, $columnCount) as $index) {
            $longest = mb_strlen((string) ($headers[$index - 1] ?? ''));
            foreach ($rows as $row) {
                $longest = max($longest, mb_strlen((string) (array_values($row)[$index - 1] ?? '')));
            }
            $sheet->getColumnDimensionByColumn($index)->setWidth(min(50, max(14, $longest + 2)));
        }

        $sheet->freezePane('A'.($headerRow + 1));
        $sheet->setAutoFilter($headerRange);

        return $spreadsheet;
    }

    public static function stream(Spreadsheet $spreadsheet): void
    {
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
    }
}
