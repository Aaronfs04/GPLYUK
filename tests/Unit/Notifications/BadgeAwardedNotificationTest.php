<?php

namespace Tests\Unit\Notifications;

use App\Models\Badge;
use App\Models\User;
use App\Notifications\BadgeAwardedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Tests\TestCase;

class BadgeAwardedNotificationTest extends TestCase
{
    public function test_notification_queues_mail_and_runs_database_synchronously(): void
    {
        $badge = new Badge([
            'name' => 'Pejuang Hijau',
            'description' => 'Hadir pada 1 kegiatan lingkungan.',
            'image_url' => '/storage/badges/pejuang.webp',
            'reward_points' => 50,
            'min_attendance' => 1,
            'is_active' => true,
        ]);
        $badge->id = 7;

        $user = new User(['name' => 'Alya', 'email' => 'alya@example.com']);
        $notification = new BadgeAwardedNotification($badge, 'Kerja bagus!');

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame(['database', 'mail'], $notification->via($user));
        $this->assertSame(['database' => 'sync'], $notification->viaConnections());

        $payload = $notification->toArray($user);
        $this->assertSame('badge_awarded', $payload['type']);
        $this->assertSame(7, $payload['badge_id']);
        $this->assertSame('Pejuang Hijau', $payload['badge_name']);
        $this->assertSame(50, $payload['reward_points']);
        $this->assertSame('Kerja bagus!', $payload['note']);
        $this->assertStringContainsString('Pejuang Hijau', $payload['message']);

        $mail = $notification->toMail($user);
        $this->assertStringContainsString('Pejuang Hijau', $mail->subject);
        $this->assertSame('Lihat Badge di Dashboard', $mail->actionText);
    }
}
