<?php

namespace Tests\Unit\Notifications;

use App\Models\Donation;
use App\Models\Event;
use App\Notifications\TransactionDecisionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Tests\TestCase;

class TransactionDecisionNotificationTest extends TestCase
{
    public function test_notification_is_queued_and_sent_via_mail(): void
    {
        $notification = new TransactionDecisionNotification(new Donation(['status' => 'verified']));

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame(['mail'], $notification->via(new AnonymousNotifiable));
    }

    public function test_verified_mail_contains_expected_details_and_events_action(): void
    {
        $donation = new Donation([
            'trx_code' => 'TRX-20270101-OKAY',
            'type' => 'event_ticket',
            'donor_name' => 'Rina',
            'amount' => 150000,
            'status' => 'verified',
            'admin_note' => 'Bukti sesuai mutasi.',
        ]);
        $donation->setRelation('event', new Event(['title' => 'Aksi Tanam Mangrove']));

        $mail = (new TransactionDecisionNotification($donation))->toMail(new AnonymousNotifiable);

        $this->assertStringContainsString('TRX-20270101-OKAY', $mail->subject);
        $this->assertStringContainsString('Diverifikasi', $mail->subject);
        $this->assertSame('Halo Rina,', $mail->greeting);
        $this->assertSame(route('events.index'), $mail->actionUrl);

        $body = implode("\n", $mail->introLines);
        $this->assertStringContainsString('Pembayaran Tiket Kegiatan', $body);
        $this->assertStringContainsString('TRX-20270101-OKAY', $body);
        $this->assertStringContainsString('Rp 150.000', $body);
        $this->assertStringContainsString('Aksi Tanam Mangrove', $body);
        $this->assertStringContainsString('Bukti sesuai mutasi.', $body);
    }

    public function test_rejected_mail_contains_reason_and_resubmit_action(): void
    {
        $donation = new Donation([
            'trx_code' => 'TRX-20270101-REJC',
            'type' => 'donation',
            'donor_name' => 'Andi',
            'amount' => 25000,
            'status' => 'rejected',
            'admin_note' => 'Foto bukti buram.',
        ]);

        $mail = (new TransactionDecisionNotification($donation))->toMail(new AnonymousNotifiable);

        $this->assertStringContainsString('TRX-20270101-REJC', $mail->subject);
        $this->assertStringContainsString('Pembaruan Status', $mail->subject);
        $this->assertSame('Halo Andi,', $mail->greeting);
        $this->assertSame(route('donations.index'), $mail->actionUrl);

        $body = implode("\n", $mail->introLines);
        $this->assertStringContainsString('Donasi Program', $body);
        $this->assertStringContainsString('TRX-20270101-REJC', $body);
        $this->assertStringContainsString('Rp 25.000', $body);
        $this->assertStringContainsString('Foto bukti buram.', $body);
    }
}
