<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    public function test_guest_can_submit_donation_with_uuid_proof_and_trx_code(): void
    {
        $response = $this->post(route('donations.store'), [
            'sender_name' => 'Donatur Peduli',
            'email' => 'donatur@example.com',
            'whatsapp' => '081234567890',
            'amount' => 50000,
            'is_anonymous' => true,
            'message' => 'Semangat GPL!',
            'proof_file' => UploadedFile::fake()->image('bukti-transfer.jpg')->size(512),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $donation = Donation::first();
        $this->assertNotNull($donation);
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-[A-Z0-9]{4}$/', $donation->trx_code);
        $this->assertSame('donation', $donation->type);
        $this->assertSame('pending', $donation->status);
        $this->assertSame('6281234567890', $donation->donor_wa);
        $this->assertTrue($donation->is_anonymous);
        $this->assertStringStartsWith('proofs/', $donation->proof_url);
        $this->assertStringNotContainsString('bukti-transfer', $donation->proof_url);

        Storage::disk('local')->assertExists($donation->proof_url);
    }

    public function test_paid_event_ticket_donation_sets_event_ticket_type(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $creator = User::factory()->create(['role_id' => $adminRole->id]);
        $event = Event::create([
            'title' => 'Workshop Lingkungan',
            'slug' => 'workshop-lingkungan',
            'description' => 'Deskripsi event',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
            'quota' => 50,
            'price' => 25000,
            'banner_url' => 'banners/test.jpg',
            'status' => 'upcoming',
            'created_by_id' => $creator->id,
        ]);

        $response = $this->post(route('donations.store'), [
            'event_id' => $event->id,
            'sender_name' => 'Peserta Workshop',
            'email' => 'peserta@example.com',
            'whatsapp' => '+6281299998888',
            'amount' => 25000,
            'proof_file' => UploadedFile::fake()->create('struk.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect();
        $donation = Donation::first();
        $this->assertSame('event_ticket', $donation->type);
        $this->assertSame($event->id, $donation->event_id);
        Storage::disk('local')->assertExists($donation->proof_url);
    }

    public function test_underpaid_event_ticket_is_rejected(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $creator = User::factory()->create(['role_id' => $adminRole->id]);
        $event = Event::create([
            'title' => 'Workshop Berbayar',
            'slug' => 'workshop-berbayar',
            'description' => 'Deskripsi event',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
            'quota' => 50,
            'price' => 100000,
            'banner_url' => 'banners/test.jpg',
            'status' => 'upcoming',
            'created_by_id' => $creator->id,
        ]);

        $this->post(route('donations.store'), [
            'event_id' => $event->id,
            'sender_name' => 'Peserta Kurang Bayar',
            'email' => 'kurang@example.com',
            'whatsapp' => '081299998888',
            'amount' => 10000,
            'proof_file' => UploadedFile::fake()->image('struk.jpg'),
        ])->assertSessionHasErrors('amount');
    }

    public function test_only_admin_can_fetch_temporary_proof_url_and_stream_file(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $volunteerRole = Role::where('slug', 'volunteer')->firstOrFail();

        $admin = User::factory()->create(['role_id' => $adminRole->id, 'email_verified_at' => now()]);
        $volunteer = User::factory()->create(['role_id' => $volunteerRole->id, 'email_verified_at' => now()]);

        $path = Storage::disk('local')->putFileAs(
            'proofs',
            UploadedFile::fake()->image('proof.png'),
            'test-proof.png',
            'private'
        );

        $donation = Donation::create([
            'trx_code' => 'TRX-20261209-ABCD',
            'type' => 'donation',
            'donor_name' => 'Test Donor',
            'donor_email' => 'donor@example.com',
            'donor_wa' => '6281234567890',
            'is_anonymous' => false,
            'amount' => 100000,
            'proof_url' => $path,
            'status' => 'pending',
        ]);

        $this->actingAs($volunteer)
            ->getJson(route('admin.transactions.proof-url', $donation))
            ->assertForbidden();

        $res = $this->actingAs($admin)
            ->getJson(route('admin.transactions.proof-url', $donation))
            ->assertOk()
            ->assertJsonStructure(['url']);

        $signedUrl = $res->json('url');
        $this->actingAs($admin)->get($signedUrl)->assertOk();
    }
}
