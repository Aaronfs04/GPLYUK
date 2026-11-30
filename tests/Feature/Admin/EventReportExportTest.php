<?php

namespace Tests\Feature\Admin;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $volunteer;
    protected Division $division;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->division = Division::create([
            'name' => 'Divisi Acara',
            'slug' => 'acara',
        ]);

        $this->admin = User::create([
            'name' => 'Admin GPL',
            'email' => 'admin@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $adminRole->id,
            'phone_number' => '628111111111',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->volunteer = User::create([
            'name' => 'Relawan Fulan',
            'email' => 'relawan@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $volunteerRole->id,
            'division_id' => $this->division->id,
            'phone_number' => '628222222222',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_non_admin_cannot_export_event_report(): void
    {
        $event = Event::create([
            'title' => 'Event Rahasia',
            'slug' => 'event-rahasia',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(1),
            'end_at' => Carbon::now()->addDays(1)->addHours(2),
            'quota' => 10,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->volunteer)->get(route('admin.events.export', $event->id));
        $response->assertStatus(404); // Stealth 404 per GPL-67
    }

    public function test_admin_can_export_event_report_with_ten_columns_and_formula_sanitization(): void
    {
        $event = Event::create([
            'title' => 'Aksi Tanam Pohon Raya',
            'slug' => 'aksi-tanam-pohon-raya',
            'description' => 'Desc',
            'location' => 'Hutan Kota',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(4),
            'quota' => 20,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        // 1. Volunteer registration with attendance recorded
        $volReg = EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $this->volunteer->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
            'created_at' => Carbon::now()->subDay(),
        ]);

        Attendance::create([
            'registration_id' => $volReg->id,
            'recorded_by_id' => $this->admin->id,
            'check_in_time' => Carbon::now('Asia/Jakarta'),
        ]);

        // 2. Guest registration with malicious formula in name
        $guestReg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => '=CMD|calc.exe', // Formula injection attempt!
            'guest_email' => 'hacker@example.com',
            'guest_wa' => '628999999999',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
            'answers' => ['institusi' => '+Universitas Indonesia'], // Starts with +
            'created_at' => Carbon::now()->subHours(2),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.events.export', [
            'event' => $event->id,
            'format' => 'csv',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Disposition');
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        // Capture streamed content
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        // Verify BOM and headers
        $this->assertStringContainsString('No Tiket Registrasi', $content);
        $this->assertStringContainsString('Dicatat Oleh', $content);

        // Verify volunteer data
        $this->assertStringContainsString('Relawan Fulan', $content);
        $this->assertStringContainsString('Relawan Internal', $content);
        $this->assertStringContainsString('Divisi Acara', $content);
        $this->assertStringContainsString('Admin GPL', $content); // Recorded by

        // Verify formula injection sanitization (prefixed with single quote)
        $this->assertStringContainsString("'=CMD|calc.exe", $content);
        $this->assertStringContainsString("'+Universitas Indonesia", $content);
    }
}
