<?php

namespace Tests\Feature\Manager;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttendancePortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ketua;
    private User $sekretaris;
    private User $volunteerAcara;
    private User $volunteerLogistik;
    private User $regularVolunteer;
    private Division $divAcara;
    private Division $divLogistik;
    private Event $todayEvent;
    private Event $pastEvent;
    private EventRegistration $regAcara;
    private EventRegistration $regLogistik;
    private EventRegistration $regGuest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $roles = [];
        foreach (['admin', 'ketua', 'sekretaris', 'bendahara', 'volunteer', 'pending'] as $slug) {
            $roles[$slug] = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        }

        $this->sekretaris = User::factory()->create([
            'role_id' => $roles['sekretaris']->id,
            'division_id' => null,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->divAcara = Division::firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'Divisi Acara', 'manager_id' => $this->sekretaris->id]
        );
        $this->divLogistik = Division::firstOrCreate(
            ['slug' => 'logistik'],
            ['name' => 'Divisi Logistik', 'manager_id' => null]
        );

        $this->admin = User::factory()->create([
            'role_id' => $roles['admin']->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->ketua = User::factory()->create([
            'role_id' => $roles['ketua']->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->volunteerAcara = User::factory()->create([
            'role_id' => $roles['volunteer']->id,
            'division_id' => $this->divAcara->id,
            'name' => 'Relawan Acara',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->volunteerLogistik = User::factory()->create([
            'role_id' => $roles['volunteer']->id,
            'division_id' => $this->divLogistik->id,
            'name' => 'Relawan Logistik',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->regularVolunteer = User::factory()->create([
            'role_id' => $roles['volunteer']->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        // Event today (active)
        $this->todayEvent = Event::create([
            'title' => 'Aksi Tanam Mangrove Hari Ini',
            'slug' => 'aksi-tanam-mangrove-hari-ini',
            'description' => 'Deskripsi aksi tanam mangrove hari ini.',
            'category' => 'public',
            'location_type' => 'physical',
            'location' => 'Pantai Indah Kapuk',
            'start_at' => now()->startOfDay(),
            'end_at' => now()->endOfDay(),
            'quota' => 50,
            'status' => 'ongoing',
            'created_by_id' => $this->admin->id,
        ]);

        // Event past (yesterday)
        $this->pastEvent = Event::create([
            'title' => 'Aksi Bersih Pantai Kemarin',
            'slug' => 'aksi-bersih-pantai-kemarin',
            'description' => 'Deskripsi aksi bersih pantai kemarin.',
            'category' => 'public',
            'location_type' => 'physical',
            'location' => 'Pantai Ancol',
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDay(),
            'quota' => 30,
            'status' => 'completed',
            'created_by_id' => $this->admin->id,
        ]);

        // Registrations for today's event
        $this->regAcara = EventRegistration::create([
            'event_id' => $this->todayEvent->id,
            'user_id' => $this->volunteerAcara->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $this->regLogistik = EventRegistration::create([
            'event_id' => $this->todayEvent->id,
            'user_id' => $this->volunteerLogistik->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $this->regGuest = EventRegistration::create([
            'event_id' => $this->todayEvent->id,
            'user_id' => null,
            'guest_name' => 'Tamu Fulan',
            'guest_email' => 'tamu@gmail.com',
            'guest_wa' => '6281234567890',
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);
    }

    public function test_non_manager_is_forbidden_from_attendance_portal(): void
    {
        $response = $this->actingAs($this->regularVolunteer)->get('/portal/presensi');
        $response->assertStatus(403);
    }

    public function test_ketua_sees_all_divisions_in_volunteer_roster(): void
    {
        $response = $this->actingAs($this->ketua)->get('/portal/presensi');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Manager/AttendancePortal')
            ->where('isTodayActive', true)
            ->where('selectedEvent.id', $this->todayEvent->id)
            ->has('volunteerRoster', 2) // Both Acara & Logistik
            ->has('guestRoster', 1)
            ->where('summary.total_registered', 3)
            ->where('summary.total_attended', 0)
        );
    }

    public function test_sekretaris_only_sees_supervised_division_in_volunteer_roster(): void
    {
        $response = $this->actingAs($this->sekretaris)->get('/portal/presensi');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Manager/AttendancePortal')
            ->where('isTodayActive', true)
            ->has('volunteerRoster', 1) // Only Acara
            ->where('volunteerRoster.0.name', 'Relawan Acara')
            ->has('guestRoster', 1) // Guests visible to all
            ->where('summary.total_registered', 2) // 1 Acara + 1 Guest
        );
    }

    public function test_portal_defaults_to_history_mode_when_no_active_event_today(): void
    {
        // Cancel today's event so only past event remains
        $this->todayEvent->update(['status' => 'cancelled']);

        $response = $this->actingAs($this->admin)->get('/portal/presensi');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Manager/AttendancePortal')
            ->where('isTodayActive', false)
            ->where('selectedEvent.id', $this->pastEvent->id)
        );
    }

    public function test_manager_can_toggle_presence_on_today_event_idempotently(): void
    {
        // 1. Toggle ON (Hadir)
        $toggleOnRes = $this->actingAs($this->sekretaris)->postJson('/portal/presensi/toggle', [
            'registration_id' => $this->regAcara->id,
            'present' => true,
        ]);

        $toggleOnRes->assertOk();
        $toggleOnRes->assertJson([
            'success' => true,
            'registration_id' => $this->regAcara->id,
            'is_present' => true,
        ]);
        $this->assertNotNull($toggleOnRes->json('check_in_time'));

        $this->assertDatabaseHas('attendances', [
            'registration_id' => $this->regAcara->id,
            'recorded_by_id' => $this->sekretaris->id,
            'revoked_at' => null,
        ]);

        // 2. Toggle OFF (Batal Centang) - Zero Physical Delete
        $toggleOffRes = $this->actingAs($this->sekretaris)->postJson('/portal/presensi/toggle', [
            'registration_id' => $this->regAcara->id,
            'present' => false,
        ]);

        $toggleOffRes->assertOk();
        $toggleOffRes->assertJson([
            'success' => true,
            'registration_id' => $this->regAcara->id,
            'is_present' => false,
            'check_in_time' => null,
        ]);

        // Row still exists in DB with revoked_at set!
        $this->assertDatabaseHas('attendances', [
            'registration_id' => $this->regAcara->id,
            'revoked_by_id' => $this->sekretaris->id,
        ]);
        $attendance = Attendance::where('registration_id', $this->regAcara->id)->first();
        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->revoked_at);
    }

    public function test_manager_cannot_toggle_presence_for_volunteer_outside_supervised_division(): void
    {
        // Sekretaris (only manages Acara) attempts to toggle Logistik volunteer
        $response = $this->actingAs($this->sekretaris)->postJson('/portal/presensi/toggle', [
            'registration_id' => $this->regLogistik->id,
            'present' => true,
        ]);

        $response->assertStatus(403);
    }

    public function test_toggle_fails_with_422_outside_event_day_wib(): void
    {
        // Past event registration
        $pastReg = EventRegistration::create([
            'event_id' => $this->pastEvent->id,
            'user_id' => $this->volunteerAcara->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->postJson('/portal/presensi/toggle', [
            'registration_id' => $pastReg->id,
            'present' => true,
        ]);

        $response->assertStatus(422);
    }
}
