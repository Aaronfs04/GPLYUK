<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use App\Notifications\TransactionDecisionNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DonationAndTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $volunteer;
    protected User $otherUser;
    protected Event $paidEvent;

    private function validPngUpload(string $name = 'proof.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->volunteer = User::factory()->create([
            'role_id' => $volunteerRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->otherUser = User::factory()->create([
            'role_id' => $volunteerRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->paidEvent = Event::create([
            'title' => 'Workshop Ekoliterasi Berbayar',
            'slug' => 'workshop-ekoliterasi-berbayar',
            'description' => 'Desc',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->addDays(5),
            'end_at' => Carbon::now('Asia/Jakarta')->addDays(5)->addHours(3),
            'quota' => 1,
            'price' => 50000,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);
    }

    public function test_public_can_view_donation_page_with_masked_anonymous_donors(): void
    {
        Donation::create([
            'trx_code' => 'TRX-20270101-ABCD',
            'type' => 'donation',
            'donor_name' => 'Rahasia Asli',
            'donor_email' => 'secret@example.com',
            'donor_wa' => '6281234567890',
            'is_anonymous' => true,
            'amount' => 100000,
            'proof_url' => 'proofs/secret.png',
            'status' => 'verified',
            'verified_by_id' => $this->admin->id,
            'verified_at' => now(),
        ]);

        $response = $this->get(route('donations.index'));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Donation')
            ->has('paymentConfig')
            ->has('recentDonations', 1)
            ->where('recentDonations.0.donor_name', 'Hamba Allah (Anonim)')
            ->missing('recentDonations.0.donor_email')
            ->missing('recentDonations.0.proof_url')
        );
    }

    public function test_guest_can_submit_donation_with_private_uuid_proof_and_trx_code(): void
    {
        Storage::fake(config('filesystems.private_disk', 'local'));

        $response = $this->post(route('donations.store'), [
            'type' => 'donation',
            'donor_name' => 'Donatur Baik',
            'donor_email' => 'DONATUR@EXAMPLE.COM',
            'donor_wa' => '081234567890',
            'is_anonymous' => false,
            'amount' => 50000,
            'message' => 'Semangat GPL!',
            'proof_file' => $this->validPngUpload('bukti-transfer-ku.png'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $donation = Donation::firstOrFail();
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-[A-Z0-9]{4}$/', $donation->trx_code);
        $this->assertSame('donatur@example.com', $donation->donor_email);
        $this->assertSame('6281234567890', $donation->donor_wa);
        $this->assertSame('pending', $donation->status);
        $this->assertStringStartsWith('proofs/', $donation->proof_url);
        $this->assertStringNotContainsString('bukti-transfer-ku', $donation->proof_url);
        Storage::disk(config('filesystems.private_disk', 'local'))->assertExists($donation->proof_url);
    }

    public function test_proof_url_and_stream_enforce_anti_idor(): void
    {
        $disk = config('filesystems.private_disk', 'local');
        Storage::fake($disk);
        $path = $this->validPngUpload('priv.png')->storeAs('proofs', 'priv.png', $disk);

        $donation = Donation::create([
            'trx_code' => 'TRX-20270101-IDOR',
            'user_id' => $this->volunteer->id,
            'type' => 'donation',
            'donor_name' => 'Owner',
            'donor_email' => $this->volunteer->email,
            'donor_wa' => '6281234567891',
            'amount' => 25000,
            'proof_url' => $path,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->getJson(route('admin.transactions.proof-url', $donation->id))->assertOk()->assertJsonStructure(['url']);
        $this->actingAs($this->volunteer)->getJson(route('admin.transactions.proof-url', $donation->id))->assertOk()->assertJsonStructure(['url']);
        $this->actingAs($this->otherUser)->getJson(route('admin.transactions.proof-url', $donation->id))->assertStatus(403);

        $signedUrl = URL::temporarySignedRoute('admin.transactions.proof-stream', now()->addMinutes(15), ['donation' => $donation->id]);
        $this->actingAs($this->admin)->get($signedUrl)->assertOk();
        $this->actingAs($this->otherUser)->get($signedUrl)->assertStatus(403);
    }

    public function test_non_admin_gets_stealth_404_on_admin_transactions(): void
    {
        $this->get(route('admin.transactions.index'))->assertStatus(404);
        $this->actingAs($this->volunteer)->get(route('admin.transactions.index'))->assertStatus(404);
        $this->actingAs($this->volunteer)->get(route('admin.transactions.export'))->assertStatus(404);
    }

    public function test_admin_verify_paid_ticket_accepts_registration_and_dispatches_queued_email(): void
    {
        Notification::fake();

        $registration = EventRegistration::create([
            'event_id' => $this->paidEvent->id,
            'guest_name' => 'Peserta Berbayar',
            'guest_email' => 'peserta@example.com',
            'guest_wa' => '6281234567892',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $donation = Donation::create([
            'trx_code' => 'TRX-20270101-TKT1',
            'event_id' => $this->paidEvent->id,
            'registration_id' => $registration->id,
            'type' => 'event_ticket',
            'donor_name' => 'Peserta Berbayar',
            'donor_email' => 'peserta@example.com',
            'donor_wa' => '6281234567892',
            'amount' => 50000,
            'proof_url' => 'proofs/tkt.png',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.transactions.verify', $donation->id), [
            'status' => 'verified',
            'admin_note' => 'Mutasi BCA cocok.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('verified', $donation->fresh()->status);
        $this->assertSame($this->admin->id, $donation->fresh()->verified_by_id);
        $this->assertSame('accepted', $registration->fresh()->approval_status);

        Notification::assertSentOnDemand(TransactionDecisionNotification::class, function ($notification) {
            return $notification instanceof ShouldQueue && $notification->donation->status === 'verified';
        });

        // Immutable decision check (re-verifying must return 422)
        $this->actingAs($this->admin)->patch(route('admin.transactions.verify', $donation->id), [
            'status' => 'rejected',
        ])->assertStatus(422);
    }

    public function test_admin_verify_paid_ticket_rolls_back_when_quota_is_full(): void
    {
        Notification::fake();

        // Fill the single seat (quota = 1)
        EventRegistration::create([
            'event_id' => $this->paidEvent->id,
            'user_id' => $this->otherUser->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $pendingReg = EventRegistration::create([
            'event_id' => $this->paidEvent->id,
            'guest_name' => 'Peserta Terlambat',
            'guest_email' => 'telat@example.com',
            'guest_wa' => '6281234567893',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $donation = Donation::create([
            'trx_code' => 'TRX-20270101-FULL',
            'event_id' => $this->paidEvent->id,
            'registration_id' => $pendingReg->id,
            'type' => 'event_ticket',
            'donor_name' => 'Peserta Terlambat',
            'donor_email' => 'telat@example.com',
            'donor_wa' => '6281234567893',
            'amount' => 50000,
            'proof_url' => 'proofs/full.png',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.transactions.verify', $donation->id), [
            'status' => 'verified',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame('pending', $donation->fresh()->status);
        $this->assertSame('pending', $pendingReg->fresh()->approval_status);
        Notification::assertNothingSent();
    }

    public function test_admin_can_update_qris_settings_and_export_sanitized_csv_and_xlsx(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.transactions.settings.update'), [
            'bank_name' => 'Mandiri',
            'bank_account' => '9876543210',
            'bank_holder' => 'GPL Resmi',
            'qris_file' => $this->validPngUpload('qris.png'),
        ])->assertRedirect();

        $config = AppSetting::paymentConfig();
        $this->assertSame('Mandiri', $config['bank_name']);
        $this->assertSame('9876543210', $config['bank_account']);
        $this->assertNotNull($config['qris_url']);

        Donation::create([
            'trx_code' => 'TRX-20270101-EXP1',
            'type' => 'donation',
            'donor_name' => '=CMD|calc.exe',
            'donor_email' => 'exp@example.com',
            'donor_wa' => '6281234567894',
            'amount' => 75000,
            'proof_url' => 'proofs/exp.png',
            'status' => 'verified',
            'verified_by_id' => $this->admin->id,
            'verified_at' => now(),
        ]);

        $csvRes = $this->actingAs($this->admin)->get(route('admin.transactions.export', ['format' => 'csv', 'status' => 'verified']));
        $csvRes->assertOk();
        ob_start();
        $csvRes->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Kode Transaksi', $csv);
        $this->assertStringContainsString("'=CMD|calc.exe", $csv);

        $xlsxRes = $this->actingAs($this->admin)->get(route('admin.transactions.export', ['format' => 'xlsx', 'status' => 'verified']));
        $xlsxRes->assertOk();
        ob_start();
        $xlsxRes->sendContent();
        $binary = ob_get_clean();
        $tmp = tempnam(sys_get_temp_dir(), 'test_trx_xlsx_');
        file_put_contents($tmp, $binary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);
        $xml = simplexml_load_string($sheetXml);
        $this->assertNotFalse($xml);
        $this->assertSame("'=CMD|calc.exe", (string) $xml->sheetData->row[1]->c[4]->is->t);
    }

    public function test_authenticated_user_cannot_cross_link_guest_registration_on_donation_submit(): void
    {
        Storage::fake(config('filesystems.private_disk', 'local'));

        $guestReg = EventRegistration::create([
            'event_id' => $this->paidEvent->id,
            'guest_name' => 'Victim Guest',
            'guest_email' => 'victim@example.com',
            'guest_wa' => '6281234567895',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $this->actingAs($this->otherUser)->post(route('donations.store'), [
            'type' => 'event_ticket',
            'event_id' => $this->paidEvent->id,
            'registration_id' => $guestReg->id,
            'donor_name' => 'Attacker',
            'donor_email' => 'victim@example.com',
            'donor_wa' => '081234567896',
            'amount' => 50000,
            'proof_file' => $this->validPngUpload('spoof.png'),
        ])->assertStatus(403);
    }

    public function test_event_ticket_donation_blocks_cancelled_completed_internal_guest_and_underpaid_amounts(): void
    {
        Storage::fake(config('filesystems.private_disk', 'local'));

        $cancelledEvent = Event::create([
            'title' => 'Event Batal',
            'slug' => 'event-batal',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->addDays(2),
            'end_at' => Carbon::now('Asia/Jakarta')->addDays(2)->addHours(2),
            'quota' => 10,
            'price' => 50000,
            'status' => 'cancelled',
            'created_by_id' => $this->admin->id,
        ]);

        $internalEvent = Event::create([
            'title' => 'Event Internal Berbayar',
            'slug' => 'event-internal-berbayar',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now('Asia/Jakarta')->addDays(3),
            'end_at' => Carbon::now('Asia/Jakarta')->addDays(3)->addHours(2),
            'quota' => 10,
            'price' => 30000,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $basePayload = [
            'type' => 'event_ticket',
            'donor_name' => 'Tester',
            'donor_email' => 'tester@example.com',
            'donor_wa' => '081234567897',
            'amount' => 50000,
            'proof_file' => $this->validPngUpload('t.png'),
        ];

        // Cancelled event rejected
        $this->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $cancelledEvent->id,
        ]))->assertSessionHasErrors('event_id');

        // Guest internal event rejected with 403
        $this->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $internalEvent->id,
            'proof_file' => $this->validPngUpload('t2.png'),
        ]))->assertStatus(403);

        // Underpaid ticket rejected
        $this->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $this->paidEvent->id,
            'amount' => 10000,
            'proof_file' => $this->validPngUpload('t3.png'),
        ]))->assertSessionHasErrors('amount');

        // Pre-existing pending ticket for cancelled event blocked on Admin verify
        $donation = Donation::create([
            'trx_code' => 'TRX-20270101-CANC',
            'event_id' => $cancelledEvent->id,
            'type' => 'event_ticket',
            'donor_name' => 'Old Buyer',
            'donor_email' => 'old@example.com',
            'donor_wa' => '6281234567898',
            'amount' => 50000,
            'proof_url' => 'proofs/old.png',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->patch(route('admin.transactions.verify', $donation->id), [
            'status' => 'verified',
        ])->assertSessionHasErrors('status');
        $this->assertSame('pending', $donation->fresh()->status);
    }

    public function test_transaction_xlsx_export_strips_invalid_xml_control_characters(): void
    {
        Donation::create([
            'trx_code' => 'TRX-20270101-CTRL',
            'type' => 'donation',
            'donor_name' => "Bad\x0BCtrl",
            'donor_email' => 'ctrl@example.com',
            'donor_wa' => '6281234567899',
            'amount' => 20000,
            'proof_url' => 'proofs/ctrl.png',
            'status' => 'verified',
            'verified_by_id' => $this->admin->id,
            'verified_at' => now(),
        ]);

        $xlsxRes = $this->actingAs($this->admin)->get(route('admin.transactions.export', ['format' => 'xlsx', 'status' => 'verified']));
        $xlsxRes->assertOk();
        ob_start();
        $xlsxRes->sendContent();
        $binary = ob_get_clean();

        $tmp = tempnam(sys_get_temp_dir(), 'test_ctrl_xlsx_');
        file_put_contents($tmp, $binary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $xml = simplexml_load_string($sheetXml);
        $this->assertNotFalse($xml);
        $this->assertSame('BadCtrl', (string) $xml->sheetData->row[1]->c[4]->is->t);
    }

    public function test_event_ticket_blocks_completed_events_and_pending_admin_on_internal_events(): void
    {
        Storage::fake('local');

        $pendingRole = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);
        $pendingUser = User::factory()->create([
            'role_id' => $pendingRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $completedEvent = Event::create([
            'title' => 'Event Selesai',
            'slug' => 'event-selesai',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->subDays(5),
            'end_at' => Carbon::now('Asia/Jakarta')->subDays(4),
            'quota' => 10,
            'price' => 50000,
            'status' => 'completed',
            'created_by_id' => $this->admin->id,
        ]);

        $internalEvent = Event::create([
            'title' => 'Event Internal Khusus Relawan',
            'slug' => 'event-internal-khusus-relawan',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now('Asia/Jakarta')->addDays(3),
            'end_at' => Carbon::now('Asia/Jakarta')->addDays(3)->addHours(2),
            'quota' => 10,
            'price' => 30000,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $basePayload = [
            'type' => 'event_ticket',
            'donor_name' => 'Tester',
            'donor_email' => 'tester@example.com',
            'donor_wa' => '081234567891',
            'amount' => 50000,
        ];

        // 1. Completed event rejected on POST /donasi
        $this->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $completedEvent->id,
            'proof_file' => $this->validPngUpload('comp.png'),
        ]))->assertSessionHasErrors('event_id');

        // 2. Pending & Admin users blocked (403) on internal event ticket
        $this->actingAs($pendingUser)->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $internalEvent->id,
            'proof_file' => $this->validPngUpload('pend.png'),
        ]))->assertStatus(403);

        $this->actingAs($this->admin)->post(route('donations.store'), array_merge($basePayload, [
            'event_id' => $internalEvent->id,
            'proof_file' => $this->validPngUpload('adm.png'),
        ]))->assertStatus(403);

        // 3. Admin verify blocked on pending ticket for now-completed event
        $donation = Donation::create([
            'trx_code' => 'TRX-20270101-DONE',
            'event_id' => $completedEvent->id,
            'type' => 'event_ticket',
            'donor_name' => 'Past Buyer',
            'donor_email' => 'past@example.com',
            'donor_wa' => '6281234567892',
            'amount' => 50000,
            'proof_url' => 'proofs/past.png',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->patch(route('admin.transactions.verify', $donation->id), [
            'status' => 'verified',
        ])->assertSessionHasErrors('status');
        $this->assertSame('pending', $donation->fresh()->status);
    }
}
