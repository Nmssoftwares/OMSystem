<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Cs\CategorySpreadsheet;
use RuntimeException;
use ZipArchive;

final class QuotationWorkbook
{
    public function __construct(private CategorySpreadsheet $template)
    {
    }

    public function render(iterable $items): string
    {
        // Reuse the application's Excel package and replace its two-column template sheet.
        $path = tempnam(sys_get_temp_dir(), 'ps-');
        $zip = new ZipArchive();
        try {
            file_put_contents($path, $this->template->template());
            if ($zip->open($path) !== true) {
                throw new RuntimeException('Cannot open the Excel template.');
            }
            $book = $zip->getFromName('xl/workbook.xml');
            $zip->addFromString('xl/workbook.xml', str_replace('name="Categories"', 'name="Quotation"', $book));
            $rows = $this->row(1, ['Category', 'Custom Category', 'Unit', 'Price (₹)']);
            $n = 1;
            foreach ($items as $item) {
                $rows .= $this->row(++$n, [$item->category, $item->custom_category_name, $item->unit, $item->price]);
            }
            $zip->addFromString('xl/worksheets/sheet1.xml',
                '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                <sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews>
                <cols><col min="1" max="2" width="36" customWidth="1"/><col min="3" max="4" width="20" customWidth="1"/></cols>
                <sheetData>'.$rows.'</sheetData><autoFilter ref="A1:D'.$n.'"/></worksheet>');
            if (!$zip->close()) {
                throw new RuntimeException('Cannot save the Excel workbook.');
            }

            return file_get_contents($path);
        } finally {
            unlink($path);
        }
    }

    private function row(int $number, array $values): string
    {
        $xml = '<row r="'.$number.'">';
        foreach ($values as $column => $value) {
            $ref = chr(65 + $column).$number;
            $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
            $xml .= $column === 3 && $number > 1
                ? '<c r="'.$ref.'"><v>'.$text.'</v></c>'
                : '<c r="'.$ref.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
        }

        return $xml.'</row>';
    }
}
