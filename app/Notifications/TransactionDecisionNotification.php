<?php

namespace App\Notifications;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransactionDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Donation $donation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amountFormatted = 'Rp ' . number_format((float) $this->donation->amount, 0, ',', '.');
        $trxCode = $this->donation->trx_code ?? ('#' . $this->donation->id);
        $label = $this->donation->type === 'event_ticket' ? 'Pembayaran Tiket Kegiatan' : 'Donasi Program';
        $eventTitle = $this->donation->event?->title;

        if ($this->donation->status === 'verified') {
            $mail = (new MailMessage)
                ->subject("Transaksi {$trxCode} Telah Diverifikasi — GPL Yuk!")
                ->greeting("Halo {$this->donation->donor_name},")
                ->line("Terima kasih! {$label} Anda dengan kode **{$trxCode}** sebesar **{$amountFormatted}** telah **terverifikasi** oleh Admin GPL Yuk!.");

            if ($eventTitle) {
                $mail->line("Kegiatan / Program: {$eventTitle}");
            }

            if ($this->donation->admin_note) {
                $mail->line("Catatan Admin: {$this->donation->admin_note}");
            }

            return $mail
                ->action('Lihat Katalog Kegiatan', route('events.index'))
                ->line('Dukungan Anda sangat berarti bagi aksi ekoliterasi bersama Green Planet Leaders.');
        }

        $mail = (new MailMessage)
            ->subject("Pembaruan Status Transaksi {$trxCode} — GPL Yuk!")
            ->greeting("Halo {$this->donation->donor_name},")
            ->line("Mohon maaf, {$label} Anda dengan kode **{$trxCode}** sebesar **{$amountFormatted}** belum dapat diverifikasi pada pemeriksaan ini.");

        if ($this->donation->admin_note) {
            $mail->line("Alasan / Catatan Admin: {$this->donation->admin_note}");
        }

        return $mail
            ->action('Kirim Ulang Bukti Transfer', route('donations.index'))
            ->line('Silakan hubungi tim GPL jika Anda memerlukan bantuan lebih lanjut.');
    }
}
