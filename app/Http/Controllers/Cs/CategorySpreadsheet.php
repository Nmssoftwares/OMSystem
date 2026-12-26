<?php

namespace App\Http\Controllers\Cs;

use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Shuchkin\SimpleXLS;
use ZipArchive;

/** Shared category and unit templates and imports. Read cell values only, never evaluate formulas. */
final class CategorySpreadsheet
{
    private const SHEET = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public function template(bool $units = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cs-');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to prepare the spreadsheet template.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
            </Types>');
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="'.self::PACKAGE.'">
                <Relationship Id="rId1" Type="'.self::REL.'/officeDocument" Target="xl/workbook.xml"/>
            </Relationships>');
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.self::SHEET.'" xmlns:r="'.self::REL.'">
                <sheets><sheet name="'.($units ? 'Units' : 'Categories').'" sheetId="1" r:id="rId1"/></sheets>
            </workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.self::PACKAGE.'">
                <Relationship Id="rId1" Type="'.self::REL.'/worksheet" Target="worksheets/sheet1.xml"/>
            </Relationships>');
            $rows = $units
                ? [['Unit Name', 'Short Name', 'Sorting'], ['Square Feet', 'Sqft', 1]]
                : [['Sorting', 'Category Name']];
            $cells = '';
            foreach ($rows as $index => $row) {
                $number = $index + 1;
                $cells .= '<row r="'.$number.'">';
                foreach ($row as $column => $value) {
                    $ref = chr(65 + $column).$number;
                    $cells .= is_int($value) ? '<c r="'.$ref.'"><v>'.$value.'</v></c>'
                        : '<c r="'.$ref.'" t="inlineStr"><is><t>'.$value.'</t></is></c>';
                }
                $cells .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="'.self::SHEET.'">
                <sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews>
                <cols><col min="1" max="1" width="'.($units ? 36 : 14).'" customWidth="1"/>
                    <col min="2" max="2" width="'.($units ? 22 : 42).'" customWidth="1"/>
                    <col min="3" max="3" width="14" customWidth="1"/></cols>
                <sheetData>'.$cells.'</sheetData>
            </worksheet>');
            $zip->close();

            return file_get_contents($path);
        } finally {
            unlink($path);
        }
    }

    public function rows(UploadedFile $file, bool $units = false): \Generator
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if ($units && $extension === 'xls') {
            try {
                $book = SimpleXLS::parseFile($file->getPathname());
                if (!$book) {
                    $this->invalid('Choose a valid Excel .xls file.');
                }
                yield from $book->readRows();
            } catch (\Throwable $exception) {
                $this->invalid('Could not read this .xls workbook. Try saving it as .xlsx or CSV.');
            }

            return;
        }
        if ($extension === 'xlsx') {
            yield from $this->workbook($file->getPathname(), $units ? 3 : 2);

            return;
        }
        if (!in_array($extension, ['csv', 'txt'], true)) {
            $this->invalid('Save the spreadsheet as .xlsx or .csv before uploading.');
        }

        $stream = fopen($file->getPathname(), 'rb');
        try {
            $line = (string) fgets($stream);
            $separator = str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : ',');
            rewind($stream);
            if (fread($stream, 3) !== "\xEF\xBB\xBF") {
                rewind($stream);
            }
            while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                yield array_map(fn ($value) => (string) $value, $row);
            }
        } finally {
            fclose($stream);
        }
    }

    private function xml(ZipArchive $zip, string $part): DOMDocument
    {
        $stat = $zip->statName($part);
        if (!$stat || $stat['size'] > 8 * 1024 * 1024) {
            $this->invalid('Missing or oversized Excel worksheet. Try exporting the sheet as CSV.');
        }
        $xml = $zip->getFromName($part);
        $doc = new DOMDocument();
        if (!$xml || stripos($xml, '<!DOCTYPE') !== false || !@$doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)
            || $doc->doctype) {
            $this->invalid('The Excel workbook could not be read.');
        }

        return $doc;
    }

    private function text(DOMElement $cell): string
    {
        $value = '';
        foreach ($cell->getElementsByTagName('t') as $text) {
            $value .= $text->textContent;
        }

        return $value;
    }

    private function workbook(string $path, int $columns): \Generator
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('Choose a valid, unencrypted .xlsx workbook.');
        }
        try {
            $sheet = $this->xml($zip, 'xl/workbook.xml')->getElementsByTagName('sheet')->item(0);
            $id = $sheet?->getAttributeNS(self::REL, 'id');
            $part = '';
            foreach ($this->xml($zip, 'xl/_rels/workbook.xml.rels')->getElementsByTagName('Relationship') as $rel) {
                if ($rel->getAttribute('Id') === $id) {
                    $target = $rel->getAttribute('Target');
                    $part = str_starts_with($target, '/') ? substr($target, 1) : 'xl/'.$target;
                    break;
                }
            }
            if (!preg_match('~^xl/worksheets/[^/]+\.xml$~', $part)) {
                $this->invalid('Place the categories on the first worksheet.');
            }
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml($zip, 'xl/sharedStrings.xml')->getElementsByTagName('si') as $entry) {
                    $strings[] = $this->text($entry);
                }
            }
            $sheet = $this->xml($zip, $part);
            foreach ($sheet->getElementsByTagName('row') as $row) {
                $values = array_fill(0, $columns, '');
                foreach ($row->getElementsByTagName('c') as $cell) {
                    if (!preg_match('/^([ABC])\d+$/', $cell->getAttribute('r'), $matches)
                        || ord($matches[1]) - 65 >= $columns) {
                        continue;
                    }
                    if ($cell->getElementsByTagName('f')->length) {
                        $this->invalid('Paste values instead of formulas in the import columns.');
                    }
                    $value = $cell->getElementsByTagName('v')->item(0)?->textContent ?? '';
                    $values[ord($matches[1]) - 65] = match ($cell->getAttribute('t')) {
                        's' => $strings[$value] ?? $this->invalid('Invalid Excel text reference.'),
                        'inlineStr' => $this->text($cell),
                        'e' => $this->invalid('Resolve Excel cell errors before uploading.'),
                        default => $value,
                    };
                }
                yield $values;
            }
        } finally {
            $zip->close();
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
