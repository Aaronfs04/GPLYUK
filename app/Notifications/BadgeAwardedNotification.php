<?php

namespace App\Notifications;

use App\Models\Badge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BadgeAwardedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Badge $badge,
        public ?string $note = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
        ];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'badge_awarded',
            'badge_id' => $this->badge->id,
            'badge_name' => $this->badge->name,
            'badge_description' => $this->badge->description,
            'badge_image_url' => $this->badge->image_url,
            'reward_points' => (int) $this->badge->reward_points,
            'note' => $this->note,
            'message' => "Selamat! Anda memperoleh badge \"{$this->badge->name}\" (+{$this->badge->reward_points} poin).",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Selamat! Anda Meraih Badge Baru: {$this->badge->name} — GPL Yuk!")
            ->greeting("Halo {$notifiable->name},")
            ->line("Luar biasa! Anda baru saja memperoleh badge **{$this->badge->name}** dengan reward **+{$this->badge->reward_points} poin**.")
            ->line($this->badge->description);

        if ($this->note) {
            $mail->line("Catatan: {$this->note}");
        }

        return $mail
            ->action('Lihat Badge di Dashboard', route('volunteer.dashboard'))
            ->line('Terima kasih atas dedikasi Anda bersama Green Planet Leaders!');
    }
}
