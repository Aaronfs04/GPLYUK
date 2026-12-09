<?php

namespace Tests\Feature\Admin;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\VolunteerApplicationDecisionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecruitmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pendingUser;
    private User $otherUser;
    private Role $roleAdmin;
    private Role $rolePending;
    private Role $roleVolunteer;
    private Division $division;
    private VolunteerApplication $application;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->roleAdmin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $this->rolePending = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);
        $this->roleVolunteer = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->division = Division::firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'Divisi Acara']
        );

        $this->admin = User::factory()->create([
            'role_id' => $this->roleAdmin->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->pendingUser = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->otherUser = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        Storage::fake(config('filesystems.private_disk', 'local'));
        $file = UploadedFile::fake()->create('cv-fulan.pdf', 500, 'application/pdf');
        $path = $file->storeAs('cvs/applications', 'cv-fulan.pdf', config('filesystems.private_disk', 'local'));

        $this->application = VolunteerApplication::create([
            'user_id' => $this->pendingUser->id,
            'division_choice_id' => $this->division->id,
            'cv_path' => $path,
            'cv_original_name' => 'cv-fulan.pdf',
            'status' => 'pending',
        ]);
    }

    public function test_non_admin_is_blocked_from_recruitment_index(): void
    {
        $response = $this->actingAs($this->pendingUser)->get('/admin/rekrutmen');
        // CheckRole returns 404 for stealth protected admin routes
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_admin_can_view_recruitment_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/rekrutmen');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Recruitment/Index')
            ->has('applications.data', 1)
            ->where('applications.data.0.id', $this->application->id)
            ->has('divisions')
        );
    }

    public function test_admin_and_applicant_can_get_cv_url_with_anti_idor_enforced(): void
    {
        // 1. Admin can access
        $adminRes = $this->actingAs($this->admin)->getJson("/admin/rekrutmen/{$this->application->id}/cv-url");
        $adminRes->assertOk();
        $adminRes->assertJsonStructure(['url']);

        // 2. Applicant themselves can access
        $ownerRes = $this->actingAs($this->pendingUser)->getJson("/admin/rekrutmen/{$this->application->id}/cv-url");
        $ownerRes->assertOk();
        $ownerRes->assertJsonStructure(['url']);

        // 3. Different user is forbidden (Anti-IDOR)
        $intruderRes = $this->actingAs($this->otherUser)->getJson("/admin/rekrutmen/{$this->application->id}/cv-url");
        $intruderRes->assertStatus(403);
    }

    public function test_temporary_signed_cv_stream_serves_file_and_rejects_unsigned(): void
    {
        $validSignedUrl = URL::temporarySignedRoute(
            'admin.recruitment.cv-stream',
            now()->addMinutes(15),
            ['application' => $this->application->id]
        );

        // Accessing with signed URL as admin
        $streamRes = $this->actingAs($this->admin)->get($validSignedUrl);
        $streamRes->assertOk();

        // Accessing without valid signature fails with 403
        $unsignedRes = $this->actingAs($this->admin)->get("/admin/rekrutmen/{$this->application->id}/cv-stream");
        $unsignedRes->assertStatus(403);
    }

    public function test_admin_can_approve_application_promoting_user_to_volunteer(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->admin)->patch("/admin/rekrutmen/{$this->application->id}/decision", [
            'decision' => 'approve',
            'admin_note' => 'Kualifikasi sangat sesuai dengan divisi.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->application->refresh();
        $this->assertEquals('approved', $this->application->status);
        $this->assertEquals('Kualifikasi sangat sesuai dengan divisi.', $this->application->admin_note);

        $this->pendingUser->refresh();
        $this->assertEquals($this->roleVolunteer->id, $this->pendingUser->role_id);
        $this->assertEquals($this->division->id, $this->pendingUser->division_id);

        Notification::assertSentTo($this->pendingUser, VolunteerApplicationDecisionNotification::class, function ($notification) {
            return $notification instanceof ShouldQueue && $notification->application->status === 'approved';
        });
    }

    public function test_admin_can_reject_application_keeping_user_as_pending(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->admin)->patch("/admin/rekrutmen/{$this->application->id}/decision", [
            'decision' => 'reject',
            'admin_note' => 'Portofolio belum mencukupi.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->application->refresh();
        $this->assertEquals('rejected', $this->application->status);
        $this->assertEquals('Portofolio belum mencukupi.', $this->application->admin_note);

        $this->pendingUser->refresh();
        $this->assertEquals($this->rolePending->id, $this->pendingUser->role_id);
        $this->assertNull($this->pendingUser->division_id);

        Notification::assertSentTo($this->pendingUser, VolunteerApplicationDecisionNotification::class, function ($notification) {
            return $notification instanceof ShouldQueue && $notification->application->status === 'rejected';
        });
    }

    public function test_decision_is_immutable_for_already_decided_application(): void
    {
        // Mark as approved first
        $this->application->update(['status' => 'approved']);

        $response = $this->actingAs($this->admin)->patch("/admin/rekrutmen/{$this->application->id}/decision", [
            'decision' => 'reject',
            'admin_note' => 'Mencoba mengubah keputusan.',
        ]);

        $response->assertStatus(422);
    }
}
