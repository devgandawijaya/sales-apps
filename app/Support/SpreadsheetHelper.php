<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lightweight, zero-dependency Excel (.xlsx) and CSV reader/writer.
 * Supports reading Excel OpenXML (.xlsx) via native PHP ZipArchive + SimpleXML,
 * as well as UTF-8 CSV files with BOM handling and automatic delimiter detection.
 */
class SpreadsheetHelper
{
    /**
     * Parse an uploaded .xlsx or .csv file into an array of associative rows keyed by normalized lowercase headers.
     *
     * @return array{headers: string[], rows: array<int, array<string, string>>}
     */
    public static function readFile(string $filePath, string $extension): array
    {
        $ext = strtolower(trim($extension));
        $rawRows = match ($ext) {
            'xlsx' => self::readXlsxRows($filePath),
            'csv', 'txt' => self::readCsvRows($filePath),
            default => throw new RuntimeException('Format berkas tidak didukung. Gunakan berkas Excel (.xlsx) atau CSV (.csv).'),
        };

        if (count($rawRows) < 2) {
            return ['headers' => $rawRows[0] ?? [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => self::normalizeHeader((string) $h), $rawRows[0]);
        $assocRows = [];

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $joined = trim(implode('', array_map('strval', $row)));
            if ($joined === '') {
                continue;
            }

            $item = ['_row_number' => (string) ($i + 1)];
            foreach ($headers as $colIdx => $header) {
                if ($header === '') {
                    continue;
                }
                $item[$header] = trim((string) ($row[$colIdx] ?? ''));
            }
            $assocRows[] = $item;
        }

        return ['headers' => $headers, 'rows' => $assocRows];
    }

    /**
     * Build a valid minimal .xlsx binary string from headers and sample rows.
     */
    public static function buildXlsxBinary(array $headers, array $rows): string
    {
        $allRows = array_merge([$headers], $rows);
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetXml .= '<row r="' . $rowNum . '">';
            foreach (array_values($row) as $cIdx => $val) {
                $colLetter = self::columnIndexToLetter($cIdx);
                $cellRef = $colLetter . $rowNum;
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                if (is_numeric($val) && $rIdx > 0 && !str_starts_with((string) $val, '0')) {
                    $sheetXml .= '<c r="' . $cellRef . '"><v>' . $escaped . '</v></c>';
                } else {
                    $sheetXml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $sheetXml .= '</row>';
        }
        $sheetXml .= '</sheetData></worksheet>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas template Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Template" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    protected static function readCsvRows(string $filePath): array
    {
        $rows = [];
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        // Detect delimiter (comma vs semicolon) from first line
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return [];
        }
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        rewind($handle);

        $lineIdx = 0;
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($lineIdx === 0 && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            }
            $rows[] = $data;
            $lineIdx++;
        }
        fclose($handle);

        return $rows;
    }

    protected static function readXlsxRows(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Berkas Excel (.xlsx) rusak atau tidak dapat dibuka.');
        }

        // Read shared strings table if present
        $sharedStrings = [];
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssContent !== false) {
            $ssXml = @simplexml_load_string($ssContent);
            if ($ssXml instanceof SimpleXMLElement) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetContent === false) {
            throw new RuntimeException('Worksheet pertama pada berkas Excel tidak ditemukan.');
        }

        $sheetXml = @simplexml_load_string($sheetContent);
        if (!$sheetXml instanceof SimpleXMLElement || !isset($sheetXml->sheetData)) {
            throw new RuntimeException('Struktur XML pada berkas Excel tidak valid.');
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowEl) {
            $rowValues = [];
            foreach ($rowEl->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = self::cellRefToColumnIndex($ref);
                $type = (string) ($cell['t'] ?? '');

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                while (count($rowValues) < $colIdx) {
                    $rowValues[] = '';
                }
                $rowValues[$colIdx] = $val;
            }
            $rows[] = $rowValues;
        }

        return $rows;
    }

    protected static function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);
        return trim((string) $header, '_');
    }

    protected static function columnIndexToLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - $mod, 26);
        }
        return $letter;
    }

    protected static function cellRefToColumnIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/i', $ref, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }
}
