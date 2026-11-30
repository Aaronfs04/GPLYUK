<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        'Waktu Pendaftaran',
        'Status Registrasi & Approval',
        'Status Kehadiran',
        'Dicatat Oleh',
    ];

    /**
     * Export event registrations and attendances to a streamed CSV response.
     */
    public function export(Event $event, string $format = 'csv'): StreamedResponse
    {
        $filename = 'Laporan-Kegiatan-' . str_replace(' ', '-', $event->title) . '-' . Carbon::now('Asia/Jakarta')->format('YmdHis') . '.' . ($format === 'xlsx' ? 'xlsx' : 'csv');

        $headers = [
            'Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return new StreamedResponse(function () use ($event) {
            $handle = fopen('php://output', 'w');

            // Prepend UTF-8 BOM so Microsoft Excel renders characters and accents properly
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Write 10 official column headers
            fputcsv($handle, $this->headers);

            // Eager load relationships for efficient streaming without memory leaks
            $event->registrations()
                ->with(['user.division', 'attendance.recordedBy'])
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
     * Format a single registration row matching the 10 official columns.
     */
    public function formatRow(EventRegistration $reg): array
    {
        $isVolunteer = $reg->user_id !== null;
        $name = $isVolunteer ? $reg->user?->name : $reg->guest_name;
        $type = $isVolunteer ? 'Relawan Internal' : 'Partisipan Publik';

        $divisionOrInstansi = '-';
        if ($isVolunteer) {
            $divisionOrInstansi = $reg->user?->division?->name ?? 'Belum Ditentukan';
        } else {
            // Check answers for common institution keys
            $answers = $reg->answers ?? [];
            foreach (['instansi', 'asal_institusi', 'institusi', 'kampus', 'universitas', 'sekolah'] as $k) {
                if (! empty($answers[$k])) {
                    $divisionOrInstansi = $answers[$k];
                    break;
                }
            }
        }

        $wa = $isVolunteer ? ($reg->user?->phone_number ?? '-') : ($reg->guest_wa ?? '-');
        $email = $isVolunteer ? ($reg->user?->email ?? '-') : ($reg->guest_email ?? '-');

        $createdAtWib = $reg->created_at
            ? Carbon::parse($reg->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s')
            : '-';

        $approvalStatus = $reg->approval_status ?? 'pending';
        $statusStr = "{$reg->status} ({$approvalStatus})";

        $attendanceStr = 'Tidak Hadir';
        $recordedBy = '-';
        if ($reg->attendance && $reg->attendance->revoked_at === null) {
            $checkInTime = $reg->attendance->check_in_time
                ? Carbon::parse($reg->attendance->check_in_time)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                : 'Hadir';
            $attendanceStr = "Hadir ({$checkInTime})";
            $recordedBy = $reg->attendance->recordedBy?->name ?? 'Sistem';
        }

        $ticketNo = 'TKT-' . str_pad((string) $reg->id, 5, '0', STR_PAD_LEFT);

        return [
            $this->sanitizeCell($ticketNo),
            $this->sanitizeCell($name ?? '-'),
            $this->sanitizeCell($type),
            $this->sanitizeCell($divisionOrInstansi),
            $this->sanitizeCell($wa),
            $this->sanitizeCell($email),
            $this->sanitizeCell($createdAtWib),
            $this->sanitizeCell($statusStr),
            $this->sanitizeCell($attendanceStr),
            $this->sanitizeCell($recordedBy),
        ];
    }

    /**
     * Prevent CSV/Excel Formula Injection (AGENTS.md Section 7.4).
     * If a cell starts with =, +, -, or @, prepend a single quote '.
     */
    public function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
