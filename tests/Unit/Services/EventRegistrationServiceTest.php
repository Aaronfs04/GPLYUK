<?php

namespace Tests\Unit\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use App\Services\Events\EventRegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventRegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected EventRegistrationService $service;
    protected User $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EventRegistrationService();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $this->creator = User::create([
            'name' => 'Event Creator',
            'email' => 'creator@example.com',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
            'phone_number' => '628100000000',
            'is_active' => true,
        ]);
    }

    public function test_get_remaining_quota_deducts_only_accepted_registrations(): void
    {
        $event = Event::create([
            'title' => 'Aksi Tanam Pohon',
            'slug' => 'aksi-tanam-pohon',
            'description' => 'Deskripsi event',
            'location' => 'Taman Kota',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(4),
            'quota' => 5,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);

        $this->assertEquals(5, $this->service->getRemainingQuota($event));

        // Pending guest registration should NOT deduct quota
        EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Pending Guest',
            'guest_email' => 'guest@example.com',
            'guest_wa' => '628111111111',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $this->assertEquals(5, $this->service->getRemainingQuota($event));

        // Accepted registration SHOULD deduct quota
        EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Accepted Guest',
            'guest_email' => 'accepted@example.com',
            'guest_wa' => '628222222222',
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $this->assertEquals(4, $this->service->getRemainingQuota($event));

        // Cancelled registration should NOT deduct quota
        EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Cancelled Guest',
            'guest_email' => 'cancelled@example.com',
            'guest_wa' => '628333333333',
            'status' => 'cancelled',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $this->assertEquals(4, $this->service->getRemainingQuota($event));
    }

    public function test_get_computed_status_in_wib(): void
    {
        $upcomingEvent = Event::create([
            'title' => 'Upcoming Event',
            'slug' => 'upcoming-event',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->addDays(1),
            'end_at' => Carbon::now('Asia/Jakarta')->addDays(2),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);
        $this->assertEquals('upcoming', $this->service->getComputedStatus($upcomingEvent));

        $ongoingEvent = Event::create([
            'title' => 'Ongoing Event',
            'slug' => 'ongoing-event',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->subHours(1),
            'end_at' => Carbon::now('Asia/Jakarta')->addHours(2),
            'quota' => 10,
            'price' => 0,
            'status' => 'ongoing',
            'created_by_id' => $this->creator->id,
        ]);
        $this->assertEquals('ongoing', $this->service->getComputedStatus($ongoingEvent));

        $completedEvent = Event::create([
            'title' => 'Completed Event',
            'slug' => 'completed-event',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now('Asia/Jakarta')->subDays(2),
            'end_at' => Carbon::now('Asia/Jakarta')->subDays(1),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);
        $this->assertEquals('completed', $this->service->getComputedStatus($completedEvent));
    }

    public function test_register_guest_creates_pending_registration_and_normalizes_phone(): void
    {
        $event = Event::create([
            'title' => 'Public Beach Cleanup',
            'slug' => 'public-beach-cleanup',
            'description' => 'Desc',
            'location' => 'Pantai Indah',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(4),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);

        $registration = $this->service->registerGuest($event, [
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi@example.com',
            'guest_wa' => '081234567890',
            'answers' => ['q1' => 'Saya siap hadir'],
        ]);

        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'event_id' => $event->id,
            'user_id' => null,
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi@example.com',
            'guest_wa' => '6281234567890',
            'approval_status' => 'pending',
            'status' => 'registered',
        ]);
    }

    public function test_register_guest_fails_for_internal_event(): void
    {
        $internalEvent = Event::create([
            'title' => 'Rapat Pleno Internal',
            'slug' => 'rapat-pleno-internal',
            'description' => 'Desc',
            'location' => 'Kantor',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(4),
            'quota' => 10,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->registerGuest($internalEvent, [
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi@example.com',
            'guest_wa' => '081234567890',
        ]);
    }

    public function test_register_volunteer_auto_accepts_and_prevents_overbooking(): void
    {
        $role = Role::create(['name' => 'Volunteer', 'slug' => 'volunteer']);
        $user1 = User::create([
            'name' => 'Relawan 1',
            'email' => 'relawan1@example.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'phone_number' => '628111111111',
            'is_active' => true,
        ]);
        $user2 = User::create([
            'name' => 'Relawan 2',
            'email' => 'relawan2@example.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'phone_number' => '628222222222',
            'is_active' => true,
        ]);

        $event = Event::create([
            'title' => 'Event Kuota Terbatas',
            'slug' => 'event-kuota-terbatas',
            'description' => 'Desc',
            'location' => 'Lab',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now()->addDays(1),
            'end_at' => Carbon::now()->addDays(1)->addHours(2),
            'quota' => 1, // Only 1 seat
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);

        $reg1 = $this->service->registerVolunteer($event, $user1, ['answers' => []]);
        $this->assertEquals('accepted', $reg1->approval_status);
        $this->assertEquals(0, $this->service->getRemainingQuota($event));

        // Second registration must fail because quota is exhausted
        $this->expectException(ValidationException::class);
        $this->service->registerVolunteer($event, $user2, ['answers' => []]);
    }

    public function test_accept_guest_decrements_quota_and_generates_whatsapp_url(): void
    {
        $event = Event::create([
            'title' => 'GPL Workshop',
            'slug' => 'gpl-workshop',
            'description' => 'Desc',
            'location' => 'Auditorium',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(5),
            'end_at' => Carbon::now()->addDays(5)->addHours(3),
            'quota' => 1,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->creator->id,
        ]);

        $guestReg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Siti Nurhaliza',
            'guest_email' => 'siti@example.com',
            'guest_wa' => '6281298765432',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $this->service->acceptGuest($event, $guestReg);
        $this->assertEquals('accepted', $guestReg->fresh()->approval_status);
        $this->assertEquals(0, $this->service->getRemainingQuota($event));

        $waUrl = $this->service->generateWhatsAppUrl($guestReg->fresh());
        $this->assertStringContainsString('https://wa.me/6281298765432', $waUrl);
        $this->assertStringContainsString('Siti%20Nurhaliza', $waUrl);
    }
}
