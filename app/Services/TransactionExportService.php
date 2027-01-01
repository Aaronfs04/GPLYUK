<?php

namespace App\Services;

use App\Models\Donation;
use Carbon\Carbon;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class TransactionExportService
{
    protected array $headers = [
        'Kode Transaksi',
        'Tanggal (WIB)',
        'Tipe',
        'Program / Kegiatan',
        'Nama Pengirim',
        'Email',
        'No WhatsApp',
        'Nominal (Rp)',
        'Status',
        'Diverifikasi Oleh',
        'Waktu Verifikasi (WIB)',
        'Catatan Admin',
    ];

    public function __construct(
        protected EventReportExportService $cellSanitizer
    ) {}

    public function export(?string $status = 'verified', string $format = 'xlsx'): StreamedResponse
    {
        $ext = $format === 'xlsx' ? 'xlsx' : 'csv';
        $filename = 'Laporan-Transaksi-GPL-' . Carbon::now('Asia/Jakarta')->format('YmdHis') . '.' . $ext;

        $query = Donation::query()
            ->with(['event:id,title', 'verifiedBy:id,name'])
            ->orderBy('created_at', 'asc');

        if ($status && in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        }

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
            return $this->streamXlsx($query, $httpHeaders);
        }

        return new StreamedResponse(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $this->headers);

            $query->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $donation) {
                    fputcsv($handle, $this->formatRow($donation));
                }
            });

            fclose($handle);
        }, 200, $httpHeaders);
    }

    protected function streamXlsx($query, array $httpHeaders): StreamedResponse
    {
        return new StreamedResponse(function () use ($query) {
            $sheetTempPath = tempnam(sys_get_temp_dir(), 'gpl_trx_sheet_');
            $xlsxTempPath = tempnam(sys_get_temp_dir(), 'gpl_trx_xlsx_');

            if ($sheetTempPath === false || $xlsxTempPath === false) {
                throw new RuntimeException('Unable to create temporary files for XLSX export.');
            }

            try {
                $sheetHandle = fopen($sheetTempPath, 'w');
                fwrite($sheetHandle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

                $rowIndex = 1;
                fwrite($sheetHandle, $this->buildXmlRow($rowIndex++, $this->headers));

                $query->chunk(100, function ($rows) use ($sheetHandle, &$rowIndex) {
                    foreach ($rows as $donation) {
                        fwrite($sheetHandle, $this->buildXmlRow($rowIndex++, $this->formatRow($donation)));
                    }
                });

                fwrite($sheetHandle, '</sheetData></worksheet>');
                fclose($sheetHandle);

                $zip = new ZipArchive();
                if ($zip->open($xlsxTempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Unable to create XLSX archive.');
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
                    . '<sheets><sheet name="Transaksi" sheetId="1" r:id="rId1"/></sheets></workbook>');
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

    protected function buildXmlRow(int $rowIndex, array $cells): string
    {
        $xml = '<row r="' . $rowIndex . '">';
        foreach (array_values($cells) as $colIdx => $cell) {
            $colLetter = chr(ord('A') + $colIdx);
            // Strip illegal XML 1.0 control characters so Excel/OOXML stays valid (BUG-004)
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $cell) ?? (string) $cell;
            $escaped = htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= '<c r="' . $colLetter . $rowIndex . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        return $xml . '</row>';
    }

    protected function formatRow(Donation $donation): array
    {
        return [
            $this->cellSanitizer->sanitizeCell($donation->trx_code ?? ('#' . $donation->id)),
            $donation->created_at ? $donation->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB' : '-',
            $donation->type === 'event_ticket' ? 'Tiket Kegiatan' : 'Donasi Program',
            $this->cellSanitizer->sanitizeCell($donation->event?->title ?? 'Umum'),
            $this->cellSanitizer->sanitizeCell($donation->donor_name . ($donation->is_anonymous ? ' (Anonim Publik)' : '')),
            $this->cellSanitizer->sanitizeCell($donation->donor_email ?? '-'),
            $this->cellSanitizer->sanitizeCell($donation->donor_wa ?? '-'),
            number_format((float) $donation->amount, 2, '.', ''),
            ucfirst($donation->status),
            $this->cellSanitizer->sanitizeCell($donation->verifiedBy?->name ?? '-'),
            $donation->verified_at ? $donation->verified_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB' : '-',
            $this->cellSanitizer->sanitizeCell($donation->admin_note ?? '-'),
        ];
    }
}
