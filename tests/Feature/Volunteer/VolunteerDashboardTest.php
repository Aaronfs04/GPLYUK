<?php

namespace Tests\Feature\Volunteer;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VolunteerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $volunteer;
    private User $pendingUser;
    private Role $roleVolunteer;
    private Role $rolePending;
    private Division $division;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->roleVolunteer = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);
        $this->rolePending = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);

        $this->division = Division::firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'Divisi Acara']
        );

        $this->volunteer = User::factory()->create([
            'role_id' => $this->roleVolunteer->id,
            'division_id' => $this->division->id,
            'phone_number' => '6281111111111',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->pendingUser = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->event = Event::create([
            'title' => 'Aksi Lingkungan Akbar',
            'slug' => 'aksi-lingkungan-akbar',
            'description' => 'Aksi lingkungan akbar peduli bumi.',
            'category' => 'public',
            'location_type' => 'physical',
            'location' => 'Taman Kota',
            'start_at' => now()->startOfDay(),
            'end_at' => now()->endOfDay(),
            'quota' => 100,
            'status' => 'upcoming',
            'created_by_id' => $this->volunteer->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard/relawan');
        $response->assertRedirect('/login');
    }

    public function test_non_volunteer_is_forbidden_from_volunteer_dashboard(): void
    {
        $response = $this->actingAs($this->pendingUser)->get('/dashboard/relawan');
        // Pending users are redirected to volunteer application
        $this->assertTrue($response->isRedirect() || $response->status() === 403);
    }

    public function test_volunteer_can_view_dashboard_with_profile_and_registrations(): void
    {
        $reg = EventRegistration::create([
            'event_id' => $this->event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->volunteer)->get('/dashboard/relawan');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/Dashboard')
            ->where('profile.id', $this->volunteer->id)
            ->where('profile.division.id', $this->division->id)
            ->has('registrations', 1)
            ->where('registrations.0.display_status', 'registered')
            ->where('registrations.0.check_in_time', null)
        );
    }

    public function test_registrations_compute_attended_status_when_attendance_recorded(): void
    {
        $reg = EventRegistration::create([
            'event_id' => $this->event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        // Record attendance
        Attendance::create([
            'registration_id' => $reg->id,
            'recorded_by_id' => $this->volunteer->id,
            'check_in_time' => now(),
            'revoked_at' => null,
        ]);

        $response = $this->actingAs($this->volunteer)->get('/dashboard/relawan');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/Dashboard')
            ->where('registrations.0.display_status', 'attended')
            ->whereNot('registrations.0.check_in_time', null)
        );
    }

    public function test_registrations_compute_cancelled_status(): void
    {
        EventRegistration::create([
            'event_id' => $this->event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'cancelled',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->volunteer)->get('/dashboard/relawan');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/Dashboard')
            ->where('registrations.0.display_status', 'cancelled')
        );
    }

    public function test_volunteer_can_update_profile_phone_number_with_normalization(): void
    {
        $response = $this->actingAs($this->volunteer)->patch('/profile', [
            'name' => 'Nama Relawan Baru',
            'email' => $this->volunteer->email,
            'phone_number' => '089876543210',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('profile.edit'));

        $this->volunteer->refresh();
        $this->assertEquals('Nama Relawan Baru', $this->volunteer->name);
        $this->assertEquals('6289876543210', $this->volunteer->phone_number);
    }

    public function test_profile_update_fails_with_invalid_phone_format(): void
    {
        $response = $this->actingAs($this->volunteer)->patch('/profile', [
            'name' => 'Nama Relawan',
            'email' => $this->volunteer->email,
            'phone_number' => '12345abc',
        ]);

        $response->assertSessionHasErrors('phone_number');
    }
}
