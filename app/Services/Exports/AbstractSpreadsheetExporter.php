<?php

namespace App\Services\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

abstract class AbstractSpreadsheetExporter
{
    /**
     * Ordered column headers for the exported CSV/XLSX sheet.
     *
     * @return list<string>
     */
    abstract protected function headers(): array;

    /**
     * Map a single Eloquent record into sanitized row cells matching headers().
     *
     * @return list<string>
     */
    abstract protected function formatRow(Model $record): array;

    /**
     * Stream a query result as either native OOXML (.xlsx) or UTF-8 BOM (.csv).
     * // ponytail: minimal native ZipArchive OOXML xlsx without external spreadsheet library
     */
    protected function streamExport(
        Builder|Relation $query,
        string $filenamePrefix,
        string $sheetName,
        string $format = 'xlsx'
    ): StreamedResponse {
        $ext = $format === 'xlsx' ? 'xlsx' : 'csv';
        $filename = $filenamePrefix . '-' . Carbon::now('Asia/Jakarta')->format('YmdHis') . '.' . $ext;

        $httpHeaders = [
            'Content-Type' => $ext === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        if ($ext === 'xlsx') {
            return $this->streamXlsx($query, $sheetName, $httpHeaders);
        }

        return new StreamedResponse(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // Prepend UTF-8 BOM so Microsoft Excel renders characters and accents properly
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $this->headers());

            $query->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $record) {
                    fputcsv($handle, $this->formatRow($record));
                }
            });

            fclose($handle);
        }, 200, $httpHeaders);
    }

    protected function streamXlsx(Builder|Relation $query, string $sheetName, array $httpHeaders): StreamedResponse
    {
        return new StreamedResponse(function () use ($query, $sheetName) {
            $sheetTempPath = tempnam(sys_get_temp_dir(), 'gpl_sheet_');
            $xlsxTempPath = tempnam(sys_get_temp_dir(), 'gpl_xlsx_');

            if ($sheetTempPath === false || $xlsxTempPath === false) {
                throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
            }

            try {
                $sheetHandle = fopen($sheetTempPath, 'w');
                fwrite($sheetHandle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

                $rowNumber = 1;
                fwrite($sheetHandle, $this->buildXmlRow($rowNumber++, $this->headers()));

                $query->chunk(100, function ($rows) use ($sheetHandle, &$rowNumber) {
                    foreach ($rows as $record) {
                        fwrite($sheetHandle, $this->buildXmlRow($rowNumber++, $this->formatRow($record)));
                    }
                });

                fwrite($sheetHandle, '</sheetData></worksheet>');
                fclose($sheetHandle);

                $zip = new ZipArchive();
                if ($zip->open($xlsxTempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Gagal menginisialisasi arsip XLSX.');
                }

                $safeSheetName = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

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
                    . "<sheets><sheet name=\"{$safeSheetName}\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
                $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    . '</Relationships>');
                $zip->addFile($sheetTempPath, 'xl/worksheets/sheet1.xml');
                $zip->close();

                readfile($xlsxTempPath);
            } finally {
                @unlink($sheetTempPath);
                @unlink($xlsxTempPath);
            }
        }, 200, $httpHeaders);
    }

    /**
     * Build a single OOXML worksheet row using inline strings with XML 1.0 control-char stripping.
     */
    protected function buildXmlRow(int $rowNumber, array $cells): string
    {
        $xml = "<row r=\"{$rowNumber}\">";

        foreach (array_values($cells) as $colIdx => $value) {
            $cellRef = $this->columnLetter($colIdx) . $rowNumber;
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value) ?? (string) $value;
            $escaped = htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "<c r=\"{$cellRef}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
        }

        return $xml . '</row>';
    }

    protected function columnLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }

        return $letter;
    }

    /**
     * Prevent CSV/Excel Formula Injection (AGENTS.md Section 7.4).
     */
    public function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = $value[0];
        $trimmedFirst = ltrim($value)[0] ?? '';

        if (
            in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || in_array($trimmedFirst, ['=', '+', '-', '@'], true)
        ) {
            return "'" . $value;
        }

        return $value;
    }
}
