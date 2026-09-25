<?php

// app/Support/Curriculum/SimpleXlsx.php

namespace App\Support\Curriculum;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads the first sheet of an .xlsx and writes a simple one-sheet .xlsx, with PHP's zip and XML
 * extensions only (no spreadsheet package). Enough for the curriculum template: text and numbers,
 * no formulas or formatting beyond "text" columns.
 */
final class SimpleXlsx
{
    /** Refuse sheets that unpack to more than this (protects against zip bombs). */
    private const MAX_XML_BYTES = 10 * 1024 * 1024;

    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /**
     * Rows of the first sheet, keyed by spreadsheet row number, each a list of cell texts
     * (missing cells are ""). Numbers come back as Excel stores them, without float noise.
     *
     * @return array<int, list<string>>
     *
     * @throws RuntimeException when the file is not a readable .xlsx
     */
    public static function read(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('not an xlsx');
        }

        try {
            $sheetPath = self::firstSheetPath($zip);
            $shared = self::sharedStrings($zip);
            $sheet = self::xml($zip, $sheetPath);
        } finally {
            $zip->close();
        }

        $rows = [];
        $sheet->registerXPathNamespace('m', self::MAIN_NS);

        foreach ($sheet->xpath('//m:sheetData/m:row') ?: [] as $row) {
            $number = (int) $row->attributes()['r'];
            $cells = [];

            foreach ($row->children(self::MAIN_NS)->c as $cell) {
                $column = self::columnIndex((string) $cell->attributes()['r']);
                $cells[$column] = self::cellText($cell, $shared);
            }

            if ($cells === []) {
                continue;
            }

            $line = [];
            for ($i = 0; $i <= max(array_keys($cells)); $i++) {
                $line[] = $cells[$i] ?? '';
            }

            $rows[$number > 0 ? $number : count($rows) + 1] = $line;
        }

        ksort($rows);

        return $rows;
    }

    /**
     * Writes rows to a new .xlsx (first row bold is not needed; every column is formatted as text
     * so Excel keeps "1.0" and leading zeros as typed). Strings become text cells, ints/floats numbers.
     *
     * @param  list<list<string|int|float>>  $rows
     */
    public static function write(string $path, array $rows, string $sheetName = 'Sheet1'): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('cannot write xlsx');
        }

        $columns = max(1, ...array_map('count', $rows ?: [[]]));
        $sheetRows = '';

        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $cells = '';

            foreach (array_values($row) as $column => $value) {
                $ref = self::columnLetters($column).$number;
                $cells .= is_int($value) || is_float($value)
                    ? '<c r="'.$ref.'" s="1"><v>'.$value.'</v></c>'
                    : '<c r="'.$ref.'" s="1" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
            }

            $sheetRows .= '<row r="'.$number.'">'.$cells.'</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml', $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', $xml.'<workbook xmlns="'.self::MAIN_NS.'" xmlns:r="'.self::REL_NS.'">'
            .'<sheets><sheet name="'.htmlspecialchars($sheetName, ENT_XML1).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        // Style 1 = number format 49 ("@", text).
        $zip->addFromString('xl/styles.xml', $xml.'<styleSheet xmlns="'.self::MAIN_NS.'">'
            .'<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
            .'</styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'<worksheet xmlns="'.self::MAIN_NS.'">'
            .'<cols><col min="1" max="'.$columns.'" width="24" style="1" customWidth="1"/></cols>'
            .'<sheetData>'.$sheetRows.'</sheetData></worksheet>');

        $zip->close();
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = self::xml($zip, 'xl/workbook.xml');
        $sheet = $workbook->children(self::MAIN_NS)->sheets->sheet[0] ?? null;
        // Not "$sheet ? ...": an element without children is falsy in SimpleXML.
        $relId = $sheet !== null ? (string) $sheet->attributes(self::REL_NS)['id'] : '';

        $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
        foreach ($rels->children(self::PACKAGE_REL_NS) as $rel) {
            if ((string) $rel->attributes()['Id'] === $relId) {
                $target = (string) $rel->attributes()['Target'];

                return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
            }
        }

        throw new RuntimeException('no sheet');
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $strings = [];
        foreach (self::xml($zip, 'xl/sharedStrings.xml')->children(self::MAIN_NS)->si as $item) {
            $strings[] = self::richText($item);
        }

        return $strings;
    }

    /**
     * @param  list<string>  $shared
     */
    private static function cellText(SimpleXMLElement $cell, array $shared): string
    {
        $type = (string) $cell->attributes()['t'];
        $children = $cell->children(self::MAIN_NS);

        return match ($type) {
            's' => $shared[(int) $children->v] ?? '',
            'inlineStr' => self::richText($children->is),
            'str', 'b', 'e' => (string) $children->v,
            default => self::number((string) $children->v),
        };
    }

    private static function richText(SimpleXMLElement $item): string
    {
        $children = $item->children(self::MAIN_NS);

        if (isset($children->t)) {
            return (string) $children->t;
        }

        $text = '';
        foreach ($children->r as $run) {
            $text .= (string) $run->children(self::MAIN_NS)->t;
        }

        return $text;
    }

    /**
     * "7" stays "7"; "1.1000000000000001" becomes "1.1".
     */
    private static function number(string $value): string
    {
        if ($value === '' || ! is_numeric($value)) {
            return $value;
        }

        $formatted = rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }

    private static function xml(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $stat = $zip->statName($name);

        if ($stat === false || $stat['size'] > self::MAX_XML_BYTES) {
            throw new RuntimeException('missing or too large: '.$name);
        }

        $content = $zip->getFromName($name);
        $xml = $content === false ? false : simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET);

        if ($xml === false) {
            throw new RuntimeException('bad xml: '.$name);
        }

        return $xml;
    }

    private static function columnIndex(string $reference): int
    {
        $letters = preg_replace('/\d+/', '', strtoupper($reference)) ?: 'A';
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private static function columnLetters(int $index): string
    {
        $letters = '';

        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letters = chr(65 + ($index - 1) % 26).$letters;
        }

        return $letters;
    }
}
