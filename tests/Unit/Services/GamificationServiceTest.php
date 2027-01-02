<?php

namespace Tests\Unit\Services;

use App\Models\Attendance;
use App\Models\Badge;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BadgeAwardedNotification;
use App\Services\Gamification\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GamificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private GamificationService $service;

    private Role $volunteerRole;

    private Role $adminRole;

    private Division $division;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(GamificationService::class);
        $this->volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);
        $this->adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $this->division = Division::firstOrCreate(['slug' => 'acara'], ['name' => 'Divisi Acara']);
    }

    public function test_award_badge_is_idempotent_and_notifies_only_once(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role_id' => $this->volunteerRole->id, 'division_id' => $this->division->id]);
        $badge = Badge::create([
            'name' => 'First Step',
            'description' => 'Hadir pertama kali.',
            'image_url' => '/storage/badges/first.webp',
            'min_attendance' => 1,
            'reward_points' => 25,
            'is_active' => true,
        ]);

        $this->assertTrue($this->service->awardBadge($user, $badge, null, 'Auto'));
        $this->assertFalse($this->service->awardBadge($user, $badge, null, 'Duplicate'));

        $this->assertDatabaseCount('user_badges', 1);
        Notification::assertSentToTimes($user, BadgeAwardedNotification::class, 1);
    }

    public function test_evaluate_auto_badges_ignores_revoked_and_cancelled_and_inactive_and_manual_badges(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);
        $volunteer = User::factory()->create(['role_id' => $this->volunteerRole->id, 'division_id' => $this->division->id]);

        $event1 = $this->createEvent($admin, 'Event A');
        $event2 = $this->createEvent($admin, 'Event B');
        $event3 = $this->createEvent($admin, 'Event C');

        // 1 valid active attendance
        $reg1 = EventRegistration::create(['user_id' => $volunteer->id, 'event_id' => $event1->id, 'status' => 'registered', 'approval_status' => 'accepted']);
        Attendance::create(['registration_id' => $reg1->id, 'recorded_by_id' => $admin->id, 'check_in_time' => now()]);

        // 1 revoked attendance (must not count)
        $reg2 = EventRegistration::create(['user_id' => $volunteer->id, 'event_id' => $event2->id, 'status' => 'registered', 'approval_status' => 'accepted']);
        Attendance::create(['registration_id' => $reg2->id, 'recorded_by_id' => $admin->id, 'check_in_time' => now(), 'revoked_at' => now(), 'revoked_by_id' => $admin->id]);

        // 1 cancelled registration (must not count)
        $reg3 = EventRegistration::create(['user_id' => $volunteer->id, 'event_id' => $event3->id, 'status' => 'cancelled', 'approval_status' => 'accepted']);
        Attendance::create(['registration_id' => $reg3->id, 'recorded_by_id' => $admin->id, 'check_in_time' => now()]);

        $b1 = Badge::create(['name' => 'Aksi 1', 'description' => '1 hadir', 'image_url' => '/storage/badges/1.webp', 'min_attendance' => 1, 'reward_points' => 10, 'is_active' => true]);
        Badge::create(['name' => 'Aksi 2', 'description' => '2 hadir', 'image_url' => '/storage/badges/2.webp', 'min_attendance' => 2, 'reward_points' => 20, 'is_active' => true]);
        Badge::create(['name' => 'Manual Only', 'description' => 'Manual', 'image_url' => '/storage/badges/m.webp', 'min_attendance' => 0, 'reward_points' => 100, 'is_active' => true]);
        Badge::create(['name' => 'Inactive', 'description' => 'Off', 'image_url' => '/storage/badges/off.webp', 'min_attendance' => 1, 'reward_points' => 30, 'is_active' => false]);

        $awarded = $this->service->evaluateAutoBadges($volunteer);

        $this->assertCount(1, $awarded);
        $this->assertSame($b1->id, $awarded[0]->id);
    }

    public function test_get_volunteer_badges_data_keeps_earned_inactive_badge_and_computes_points(): void
    {
        Notification::fake();

        $volunteer = User::factory()->create(['role_id' => $this->volunteerRole->id, 'division_id' => $this->division->id]);
        $activeEarned = Badge::create(['name' => 'Active Earned', 'description' => 'd', 'image_url' => '/storage/badges/a.webp', 'min_attendance' => 1, 'reward_points' => 20, 'is_active' => true]);
        Badge::create(['name' => 'Active Locked', 'description' => 'd', 'image_url' => '/storage/badges/b.webp', 'min_attendance' => 3, 'reward_points' => 40, 'is_active' => true]);
        $inactiveEarned = Badge::create(['name' => 'Legacy Earned', 'description' => 'd', 'image_url' => '/storage/badges/c.webp', 'min_attendance' => 1, 'reward_points' => 30, 'is_active' => false]);

        $this->service->awardBadge($volunteer, $activeEarned);
        $this->service->awardBadge($volunteer, $inactiveEarned);

        $data = $this->service->getVolunteerBadgesData($volunteer);

        $this->assertSame(50, $data['stats']['total_points']);
        $this->assertSame(2, $data['stats']['unlocked_count']);
        $this->assertSame(3, $data['stats']['total_badges']);
        $this->assertCount(3, $data['badges']);
    }

    public function test_analytics_dashboard_whitelists_invalid_ranges(): void
    {
        $analytics = $this->service->getAnalyticsDashboard('invalid_range', 'bogus_range');

        $this->assertSame('6_months', $analytics['filters']['growth_range']);
        $this->assertSame('all_time', $analytics['filters']['leaderboard_range']);
        $this->assertCount(6, $analytics['growthChart']);
    }

    private function createEvent(User $creator, string $title): Event
    {
        return Event::create([
            'title' => $title,
            'slug' => str()->slug($title) . '-' . uniqid(),
            'description' => 'Deskripsi event',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => now(),
            'end_at' => now()->addHours(2),
            'quota' => 20,
            'price' => 0,
            'status' => 'ongoing',
            'created_by_id' => $creator->id,
        ]);
    }
}
