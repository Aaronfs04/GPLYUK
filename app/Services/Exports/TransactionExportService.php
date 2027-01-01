<?php

namespace App\Services\Exports;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionExportService extends AbstractSpreadsheetExporter
{
    public function export(?string $status = 'verified', string $format = 'xlsx'): StreamedResponse
    {
        $query = Donation::query()
            ->with(['event:id,title', 'verifiedBy:id,name'])
            ->orderBy('created_at', 'asc');

        if ($status && in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        }

        return $this->streamExport($query, 'Laporan-Transaksi-GPL', 'Transaksi', $format);
    }

    protected function headers(): array
    {
        return [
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
    }

    protected function formatRow(Model $donation): array
    {
        /** @var Donation $donation */
        return [
            $this->sanitizeCell($donation->trx_code ?? ('#' . $donation->id)),
            $donation->created_at ? $donation->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB' : '-',
            $donation->type === 'event_ticket' ? 'Tiket Kegiatan' : 'Donasi Program',
            $this->sanitizeCell($donation->event?->title ?? 'Umum'),
            $this->sanitizeCell($donation->donor_name . ($donation->is_anonymous ? ' (Anonim Publik)' : '')),
            $this->sanitizeCell($donation->donor_email ?? '-'),
            $this->sanitizeCell($donation->donor_wa ?? '-'),
            number_format((float) $donation->amount, 2, '.', ''),
            ucfirst($donation->status),
            $this->sanitizeCell($donation->verifiedBy?->name ?? '-'),
            $donation->verified_at ? $donation->verified_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB' : '-',
            $this->sanitizeCell($donation->admin_note ?? '-'),
        ];
    }
}
