<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Badge;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BadgeAwardedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GamificationAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $ketuaRole;

    private Role $volunteerRole;

    private Role $pendingRole;

    private Division $division;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $this->ketuaRole = Role::firstOrCreate(['slug' => 'ketua'], ['name' => 'Ketua']);
        $this->volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);
        $this->pendingRole = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);
        $this->division = Division::firstOrCreate(['slug' => 'acara'], ['name' => 'Divisi Acara']);
    }

    public function test_non_admin_and_guest_receive_stealth_404_on_gamification_routes(): void
    {
        $volunteer = User::factory()->create(['role_id' => $this->volunteerRole->id, 'email_verified_at' => now()]);
        $ketua = User::factory()->create(['role_id' => $this->ketuaRole->id, 'email_verified_at' => now()]);

        $this->get(route('admin.gamification.index'))->assertNotFound();
        $this->actingAs($volunteer)->get(route('admin.gamification.index'))->assertNotFound();
        $this->actingAs($ketua)->get(route('admin.gamification.index'))->assertNotFound();
    }

    public function test_admin_can_crud_master_badge_and_svg_is_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_id' => $this->adminRole->id, 'email_verified_at' => now()]);

        // Reject SVG upload (stored XSS hardening)
        $svg = UploadedFile::fake()->createWithContent('evil.svg', '<svg onload="alert(1)"></svg>');
        $this->actingAs($admin)->post(route('admin.gamification.badges.store'), [
            'name' => 'XSS Badge',
            'description' => 'Should fail',
            'image_file' => $svg,
            'min_attendance' => 1,
            'reward_points' => 10,
        ])->assertSessionHasErrors('image_file');

        // Store valid 1x1 PNG (Linux CI WebP compatible)
        $png = $this->fakePng('badge.png');
        $this->actingAs($admin)->post(route('admin.gamification.badges.store'), [
            'name' => 'Pionir Ekoliterasi',
            'description' => 'Hadir minimal 1 kegiatan.',
            'image_file' => $png,
            'min_attendance' => 1,
            'reward_points' => 50,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $badge = Badge::where('name', 'Pionir Ekoliterasi')->firstOrFail();
        $this->assertStringContainsString('/badges/', $badge->image_url);
        if (function_exists('imagewebp')) {
            $this->assertStringEndsWith('.webp', $badge->image_url);
        }

        // Update without replacing image
        $this->actingAs($admin)->put(route('admin.gamification.badges.update', $badge), [
            'name' => 'Pionir Hijau',
            'description' => 'Updated desc',
            'min_attendance' => 2,
            'reward_points' => 75,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $badge->refresh();
        $this->assertSame('Pionir Hijau', $badge->name);
        $this->assertSame(75, $badge->reward_points);

        // Delete badge
        $this->actingAs($admin)->delete(route('admin.gamification.badges.destroy', $badge))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('badges', ['id' => $badge->id]);
    }

    public function test_attendance_toggle_auto_awards_badge_idempotently_and_never_revokes(): void
    {
        Notification::fake();

        $ketua = User::factory()->create(['role_id' => $this->ketuaRole->id, 'email_verified_at' => now()]);
        $volunteer = User::factory()->create([
            'role_id' => $this->volunteerRole->id,
            'division_id' => $this->division->id,
            'email_verified_at' => now(),
        ]);

        $badge = Badge::create([
            'name' => 'Hadir Perdana',
            'description' => 'Kehadiran pertama.',
            'image_url' => '/storage/badges/perdana.webp',
            'min_attendance' => 1,
            'reward_points' => 30,
            'is_active' => true,
        ]);

        $event = Event::create([
            'title' => 'Aksi Tanam Mangrove',
            'slug' => 'aksi-tanam-mangrove',
            'description' => 'Kegiatan hari ini',
            'location' => 'Pantai Indah',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => now(),
            'end_at' => now()->addHours(3),
            'quota' => 50,
            'price' => 0,
            'status' => 'ongoing',
            'created_by_id' => $ketua->id,
        ]);

        $registration = EventRegistration::create([
            'user_id' => $volunteer->id,
            'event_id' => $event->id,
            'status' => 'registered',
            'approval_status' => 'accepted',
        ]);

        // First check-in triggers auto-badge
        $res = $this->actingAs($ketua)->postJson(route('attendance.toggle'), [
            'registration_id' => $registration->id,
            'present' => true,
        ]);
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('awarded_badges.0.id', $badge->id);

        $this->assertDatabaseHas('user_badges', [
            'user_id' => $volunteer->id,
            'badge_id' => $badge->id,
            'awarded_by_id' => null,
        ]);
        Notification::assertSentToTimes($volunteer, BadgeAwardedNotification::class, 1);

        // Uncheck does NOT revoke earned badge
        $this->actingAs($ketua)->postJson(route('attendance.toggle'), [
            'registration_id' => $registration->id,
            'present' => false,
        ])->assertOk()->assertJsonPath('awarded_badges', []);

        $this->assertDatabaseHas('user_badges', [
            'user_id' => $volunteer->id,
            'badge_id' => $badge->id,
        ]);

        // Re-check does NOT duplicate badge or notification
        $this->actingAs($ketua)->postJson(route('attendance.toggle'), [
            'registration_id' => $registration->id,
            'present' => true,
        ])->assertOk()->assertJsonPath('awarded_badges', []);

        $this->assertDatabaseCount('user_badges', 1);
        Notification::assertSentToTimes($volunteer, BadgeAwardedNotification::class, 1);
    }

    public function test_volunteer_dashboard_shows_badges_and_notification_read_enforces_anti_idor(): void
    {
        $volunteer = User::factory()->create([
            'role_id' => $this->volunteerRole->id,
            'division_id' => $this->division->id,
            'email_verified_at' => now(),
        ]);
        $otherVolunteer = User::factory()->create([
            'role_id' => $this->volunteerRole->id,
            'division_id' => $this->division->id,
            'email_verified_at' => now(),
        ]);

        $badge = Badge::create([
            'name' => 'Relawan Aktif',
            'description' => 'Terlibat dalam aksi nyata.',
            'image_url' => '/storage/badges/aktif.webp',
            'min_attendance' => 1,
            'reward_points' => 40,
            'is_active' => true,
        ]);

        // Manually run service so database notification is actually persisted (sync)
        \Illuminate\Support\Facades\Mail::fake();
        app(\App\Services\Gamification\GamificationService::class)->awardBadge($volunteer, $badge, null, 'Selamat!');

        $notification = $volunteer->unreadNotifications()->firstOrFail();

        $this->actingAs($volunteer)->get(route('volunteer.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Volunteer/Dashboard')
                ->where('gamificationStats.total_points', 40)
                ->where('gamificationStats.unlocked_count', 1)
                ->has('badges', 1)
                ->has('unreadNotifications', 1)
            );

        // Anti-IDOR: another user cannot mark this notification as read
        $this->actingAs($otherVolunteer)
            ->postJson(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        // Owner marks notification read
        $this->actingAs($volunteer)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_manual_award_and_analytics_dashboard(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role_id' => $this->adminRole->id, 'email_verified_at' => now()]);
        $pending = User::factory()->create(['role_id' => $this->pendingRole->id, 'email_verified_at' => now()]);
        $volTop = User::factory()->create(['name' => 'Zara Top', 'role_id' => $this->volunteerRole->id, 'division_id' => $this->division->id]);
        $volSecond = User::factory()->create(['name' => 'Budi Second', 'role_id' => $this->volunteerRole->id, 'division_id' => $this->division->id]);

        $badgeHigh = Badge::create([
            'name' => 'Duta Lingkungan',
            'description' => 'Apresiasi khusus',
            'image_url' => '/storage/badges/duta.webp',
            'min_attendance' => 0,
            'reward_points' => 100,
            'is_active' => true,
        ]);

        // Block awarding to pending account
        $this->actingAs($admin)->post(route('admin.gamification.award'), [
            'user_id' => $pending->id,
            'badge_id' => $badgeHigh->id,
        ])->assertRedirect()->assertSessionHas('error');

        // Award to volunteer succeeds
        $this->actingAs($admin)->post(route('admin.gamification.award'), [
            'user_id' => $volTop->id,
            'badge_id' => $badgeHigh->id,
            'note' => 'Koordinator terbaik',
        ])->assertRedirect()->assertSessionHas('success');

        // Duplicate award blocked with flash error
        $this->actingAs($admin)->post(route('admin.gamification.award'), [
            'user_id' => $volTop->id,
            'badge_id' => $badgeHigh->id,
        ])->assertRedirect()->assertSessionHas('error');

        // Create event with attendance to verify analytics
        $event = Event::create([
            'title' => 'Workshop Kompos',
            'slug' => 'workshop-kompos',
            'description' => 'Workshop',
            'location' => 'Bandung',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => now()->subDay(),
            'end_at' => now(),
            'quota' => 10,
            'price' => 0,
            'status' => 'completed',
            'created_by_id' => $admin->id,
        ]);

        $reg1 = EventRegistration::create(['user_id' => $volTop->id, 'event_id' => $event->id, 'status' => 'registered', 'approval_status' => 'accepted']);
        EventRegistration::create(['user_id' => $volSecond->id, 'event_id' => $event->id, 'status' => 'registered', 'approval_status' => 'accepted']);
        Attendance::create(['registration_id' => $reg1->id, 'recorded_by_id' => $admin->id, 'check_in_time' => now()]);

        $this->actingAs($admin)->get(route('admin.gamification.index', ['growth_range' => '6_months', 'leaderboard_range' => 'all_time']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Gamification/Index')
                ->where('summary.total_volunteers', 2)
                ->where('summary.total_badges', 1)
                ->where('summary.total_badges_awarded', 1)
                ->where('summary.average_attendance_rate', 50)
                ->where('leaderboard.0.user_id', $volTop->id)
                ->where('leaderboard.0.total_points', 100)
                ->where('attendanceChart.0.rate', 50)
                ->has('badges', 1)
                ->has('volunteers', 2)
            );
    }

    private function fakePng(string $name): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }
}
