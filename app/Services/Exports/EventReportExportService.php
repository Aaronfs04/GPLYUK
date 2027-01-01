<?php

namespace App\Services\Exports;

use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventReportExportService extends AbstractSpreadsheetExporter
{
    public function export(Event $event, string $format = 'csv'): StreamedResponse
    {
        $safeTitle = Str::slug($event->title) ?: 'kegiatan';
        $query = $event->registrations()
            ->with(['user.division', 'attendance'])
            ->orderBy('created_at', 'asc');

        return $this->streamExport($query, "Laporan-Kegiatan-{$safeTitle}", 'Laporan Kegiatan', $format);
    }

    /**
     * Official 10 column headers per AGENTS.md Section 7.6.
     */
    protected function headers(): array
    {
        return [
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
    }

    /**
     * Format a single registration row matching the 10 official columns in AGENTS.md Section 7.6.
     */
    public function formatRow(Model $reg): array
    {
        /** @var EventRegistration $reg */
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
}
