<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class EventReportExportService
{
    /**
     * Official 10 column headers per AGENTS.md Section 7.6.
     */
    protected array $headers = [
        'No Tiket Registrasi',
        'Nama Lengkap',
        'Tipe Peserta',
        'Divisi / Asal Instansi',
        'Nomor WhatsApp',
        'Email',
        'Jawaban Form Kustom',
        'Status Seleksi',
        'Status Kehadiran Lapangan',
        'Waktu Check-In Presensi',
    ];

    /**
     * Export event registrations and attendances to a streamed CSV or native OOXML XLSX response.
     */
    public function export(Event $event, string $format = 'csv'): StreamedResponse
    {
        $ext = $format === 'xlsx' ? 'xlsx' : 'csv';
        $safeTitle = Str::slug($event->title) ?: 'kegiatan';
        $filename = 'Laporan-Kegiatan-' . $safeTitle . '-' . Carbon::now('Asia/Jakarta')->format('YmdHis') . '.' . $ext;

        $headers = [
            'Content-Type' => $ext === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        if ($ext === 'xlsx') {
            return $this->streamXlsx($event, $headers);
        }

        return new StreamedResponse(function () use ($event) {
            $handle = fopen('php://output', 'w');

            // Prepend UTF-8 BOM so Microsoft Excel renders characters and accents properly
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Write 10 official column headers
            fputcsv($handle, $this->headers);

            $event->registrations()
                ->with(['user.division', 'attendance'])
                ->orderBy('created_at', 'asc')
                ->chunk(100, function ($registrations) use ($handle) {
                    foreach ($registrations as $reg) {
                        fputcsv($handle, $this->formatRow($reg));
                    }
                });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Build and stream a valid OOXML (.xlsx) archive using native PHP ZipArchive.
     */
    protected function streamXlsx(Event $event, array $headers): StreamedResponse
    {
        // ponytail: minimal native ZipArchive OOXML xlsx without external spreadsheet library
        return new StreamedResponse(function () use ($event) {
            $sheetTempPath = tempnam(sys_get_temp_dir(), 'gpl_sheet_');
            $xlsxTempPath = tempnam(sys_get_temp_dir(), 'gpl_xlsx_');

            if ($sheetTempPath === false || $xlsxTempPath === false) {
                throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
            }

            try {
                $sheetHandle = fopen($sheetTempPath, 'w');
                fwrite($sheetHandle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n");
                fwrite($sheetHandle, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

                $rowNumber = 1;
                fwrite($sheetHandle, $this->buildXmlRow($rowNumber++, $this->headers));

                $event->registrations()
                    ->with(['user.division', 'attendance'])
                    ->orderBy('created_at', 'asc')
                    ->chunk(100, function ($registrations) use ($sheetHandle, &$rowNumber) {
                        foreach ($registrations as $reg) {
                            fwrite($sheetHandle, $this->buildXmlRow($rowNumber++, $this->formatRow($reg)));
                        }
                    });

                fwrite($sheetHandle, '</sheetData></worksheet>');
                fclose($sheetHandle);

                $zip = new ZipArchive();
                if ($zip->open($xlsxTempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Gagal menginisialisasi arsip XLSX.');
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
                    . '<sheets><sheet name="Laporan Kegiatan" sheetId="1" r:id="rId1"/></sheets>'
                    . '</workbook>');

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
        }, 200, $headers);
    }

    /**
     * Build a single OOXML worksheet row using inline strings.
     */
    protected function buildXmlRow(int $rowNumber, array $cells): string
    {
        $xml = "<row r=\"{$rowNumber}\">";

        foreach (array_values($cells) as $colIdx => $value) {
            $cellRef = $this->columnLetter($colIdx) . $rowNumber;
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);
            $escaped = htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "<c r=\"{$cellRef}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
        }

        return $xml . '</row>';
    }

    /**
     * Convert 0-based column index to Excel column letters (A..Z, AA..).
     */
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
     * Format a single registration row matching the 10 official columns in AGENTS.md Section 7.6.
     */
    public function formatRow(EventRegistration $reg): array
    {
        $isVolunteer = $reg->user_id !== null;
        $name = $isVolunteer ? $reg->user?->name : $reg->guest_name;
        $type = $isVolunteer ? 'Relawan Internal' : 'Partisipan Publik';

        $divisionOrInstansi = '-';
        $answers = is_array($reg->answers) ? $reg->answers : [];

        if ($isVolunteer) {
            $divisionOrInstansi = $reg->user?->division?->name ?? 'Belum Ditentukan';
        } else {
            foreach (['instansi', 'asal_institusi', 'institusi', 'kampus', 'universitas', 'sekolah'] as $k) {
                if (! empty($answers[$k])) {
                    $divisionOrInstansi = (string) $answers[$k];
                    break;
                }
            }
        }

        $wa = $isVolunteer ? ($reg->user?->phone_number ?? '-') : ($reg->guest_wa ?? '-');
        $email = $isVolunteer ? ($reg->user?->email ?? '-') : ($reg->guest_email ?? '-');

        $flattenedAnswers = '-';
        if (! empty($answers)) {
            $parts = [];
            foreach ($answers as $key => $val) {
                if ($val !== null && $val !== '') {
                    $formattedVal = is_array($val) ? implode(', ', $val) : (string) $val;
                    $parts[] = "{$key}: {$formattedVal}";
                }
            }
            if (! empty($parts)) {
                $flattenedAnswers = implode('; ', $parts);
            }
        }

        $approvalStatus = ucfirst($reg->approval_status ?? 'pending');
        if ($reg->status === 'cancelled') {
            $approvalStatus .= ' (Cancelled)';
        }

        $hasActiveAttendance = $reg->attendance && $reg->attendance->revoked_at === null;
        $attendanceStatus = $hasActiveAttendance ? 'Attended' : 'Registered';

        $checkInWib = '-';
        if ($hasActiveAttendance && $reg->attendance->check_in_time) {
            $checkInWib = Carbon::parse($reg->attendance->check_in_time)
                ->timezone('Asia/Jakarta')
                ->format('Y-m-d H:i:s') . ' WIB';
        }

        $ticketNo = 'TKT-' . str_pad((string) $reg->id, 5, '0', STR_PAD_LEFT);

        return [
            $this->sanitizeCell($ticketNo),
            $this->sanitizeCell($name ?? '-'),
            $this->sanitizeCell($type),
            $this->sanitizeCell($divisionOrInstansi),
            $this->sanitizeCell($wa),
            $this->sanitizeCell($email),
            $this->sanitizeCell($flattenedAnswers),
            $this->sanitizeCell($approvalStatus),
            $this->sanitizeCell($attendanceStatus),
            $this->sanitizeCell($checkInWib),
        ];
    }

    /**
     * Prevent CSV/Excel Formula Injection (AGENTS.md Section 7.4).
     * Prefix formula triggers (=, +, -, @, \t, \r or leading whitespace before formula chars).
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
