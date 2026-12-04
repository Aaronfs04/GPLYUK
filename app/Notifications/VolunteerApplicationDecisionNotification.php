<?php

namespace App\Notifications;

use App\Models\VolunteerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VolunteerApplicationDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VolunteerApplication $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $divisionName = $this->application->divisionChoice?->name ?? 'GPL Yuk!';
        $note = $this->application->admin_note;

        if ($this->application->status === 'approved') {
            $mail = (new MailMessage)
                ->subject('Selamat! Lamaran Relawan GPL Yuk! Anda Diterima')
                ->greeting("Halo {$notifiable->name},")
                ->line("Selamat! Lamaran Anda untuk bergabung di {$divisionName} telah disetujui oleh Admin GPL Yuk!.");

            if ($note) {
                $mail->line("Catatan Admin: {$note}");
            }

            return $mail
                ->action('Buka Dashboard Relawan', route('volunteer.dashboard'))
                ->line('Mari berkontribusi bersama dalam aksi ekoliterasi GPL Yuk!.');
        }

        $mail = (new MailMessage)
            ->subject('Pembaruan Status Lamaran Relawan GPL Yuk!')
            ->greeting("Halo {$notifiable->name},")
            ->line("Mohon maaf, lamaran Anda untuk {$divisionName} belum dapat disetujui pada periode seleksi ini.");

        if ($note) {
            $mail->line("Catatan Admin: {$note}");
        }

        return $mail
            ->action('Ajukan Lamaran Ulang', route('volunteer.apply'))
            ->line('Anda dapat memperbaiki berkas CV dan mendaftar kembali.');
    }
}
