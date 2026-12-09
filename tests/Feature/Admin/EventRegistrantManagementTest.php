<?php

namespace Tests\Feature\Admin;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRegistrantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $volunteer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->admin = User::create([
            'name' => 'Admin GPL',
            'email' => 'admin@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $adminRole->id,
            'phone_number' => '628111111111',
            'is_active' => true,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->volunteer = User::create([
            'name' => 'Volunteer Fulan',
            'email' => 'volunteer@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $volunteerRole->id,
            'phone_number' => '628222222222',
            'is_active' => true,
        ]);
        $this->volunteer->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_admin_can_view_event_registrants_page(): void
    {
        $event = Event::create([
            'title' => 'Workshop Lingkungan',
            'slug' => 'workshop-lingkungan',
            'description' => 'Desc',
            'location' => 'Kantor',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        // Guest registration
        EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Tamu Pertama',
            'guest_email' => 'tamu@example.com',
            'guest_wa' => '6281234567890',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        // Volunteer registration
        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.events.registrants', $event->id));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Events/Registrants')
            ->where('event.id', $event->id)
            ->has('guestRegistrants', 1)
            ->has('volunteerRegistrants', 1)
            ->where('guestRegistrants.0.guest_name', 'Tamu Pertama')
            ->where('volunteerRegistrants.0.user.id', $this->volunteer->id)
        );
    }

    public function test_admin_can_accept_pending_guest_registration(): void
    {
        $event = Event::create([
            'title' => 'Aksi Bersih',
            'slug' => 'aksi-bersih',
            'description' => 'Desc',
            'location' => 'Pantai',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(2),
            'quota' => 2,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $guest = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Dewi Sartika',
            'guest_email' => 'dewi@example.com',
            'guest_wa' => '6281234567890',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(
            route('admin.events.registrants.accept', [$event->id, $guest->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('accepted', $guest->fresh()->approval_status);
    }

    public function test_admin_cannot_accept_guest_when_quota_exhausted(): void
    {
        $event = Event::create([
            'title' => 'Aksi Bersih Kuota 1',
            'slug' => 'aksi-bersih-kuota-1',
            'description' => 'Desc',
            'location' => 'Pantai',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(2),
            'quota' => 1, // Only 1 slot
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        // First accepted registration takes the only slot
        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        // Second guest is pending
        $guest2 = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Guest Kedua',
            'guest_email' => 'guest2@example.com',
            'guest_wa' => '6281234567891',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(
            route('admin.events.registrants.accept', [$event->id, $guest2->id])
        );

        $response->assertSessionHasErrors('quota');
        $this->assertEquals('pending', $guest2->fresh()->approval_status);
    }

    public function test_admin_can_reject_guest_registration(): void
    {
        $event = Event::create([
            'title' => 'Aksi Penanaman',
            'slug' => 'aksi-penanaman',
            'description' => 'Desc',
            'location' => 'Gunung',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(5),
            'end_at' => Carbon::now()->addDays(5)->addHours(2),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $guest = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Peserta Ditolak',
            'guest_email' => 'ditolak@example.com',
            'guest_wa' => '6281234567890',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(
            route('admin.events.registrants.reject', [$event->id, $guest->id]),
            ['admin_note' => 'Maaf, data tidak lengkap.']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('rejected', $guest->fresh()->approval_status);
        $this->assertEquals('Maaf, data tidak lengkap.', $guest->fresh()->notes);
    }
}
