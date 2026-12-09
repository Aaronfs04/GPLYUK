<?php

namespace Tests\Feature\Volunteer;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolePending;
    protected Role $roleVolunteer;
    protected Role $roleAdmin;
    protected Division $division;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->rolePending = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);
        $this->roleVolunteer = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);
        $this->roleAdmin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);

        $this->division = Division::firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'Divisi Acara']
        );
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/daftar-relawan');
        $response->assertRedirect('/login');
    }

    public function test_unverified_pending_user_is_redirected_to_verify_email(): void
    {
        $unverifiedUser = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => null,
            'is_active' => true,
        ]);

        $response = $this->actingAs($unverifiedUser)->get('/daftar-relawan');
        $response->assertRedirect(route('verification.notice'));
    }

    public function test_non_pending_user_is_forbidden_from_application_page(): void
    {
        $volunteer = User::factory()->create([
            'role_id' => $this->roleVolunteer->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($volunteer)->get('/daftar-relawan');
        $response->assertStatus(403);
    }

    public function test_pending_user_can_view_application_form_state_a(): void
    {
        $user = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/daftar-relawan');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/ApplicationForm')
            ->has('divisions')
            ->where('latestApplication', null)
        );
    }

    public function test_pending_user_can_submit_cv_application_stored_with_uuid(): void
    {
        Storage::fake(config('filesystems.private_disk', 'local'));

        $user = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->create('curriculum-vitae.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($user)->post('/daftar-relawan', [
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ]);

        $response->assertRedirect(route('volunteer.apply'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('volunteer_applications', [
            'user_id' => $user->id,
            'division_choice_id' => $this->division->id,
            'cv_original_name' => 'curriculum-vitae.pdf',
            'status' => 'pending',
        ]);

        $application = VolunteerApplication::where('user_id', $user->id)->first();
        $this->assertNotNull($application);
        $this->assertStringStartsWith('cvs/applications/', $application->cv_path);

        Storage::disk(config('filesystems.private_disk', 'local'))->assertExists($application->cv_path);
    }

    public function test_state_b_pending_user_sees_pending_banner_and_cannot_resubmit(): void
    {
        $user = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        VolunteerApplication::create([
            'user_id' => $user->id,
            'division_choice_id' => $this->division->id,
            'cv_path' => 'cvs/applications/test.pdf',
            'cv_original_name' => 'test.pdf',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get('/daftar-relawan');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/ApplicationForm')
            ->where('latestApplication.status', 'pending')
            ->where('latestApplication.division_choice_id', $this->division->id)
        );

        // Try submitting again while pending
        $file = UploadedFile::fake()->create('second.pdf', 500, 'application/pdf');
        $submitResponse = $this->actingAs($user)->post('/daftar-relawan', [
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ]);

        $submitResponse->assertSessionHasErrors('cv_file');
        $this->assertEquals(1, VolunteerApplication::where('user_id', $user->id)->count());
    }

    public function test_state_c_rejected_applicant_can_reapply_creating_new_record(): void
    {
        Storage::fake(config('filesystems.private_disk', 'local'));

        $user = User::factory()->create([
            'role_id' => $this->rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $firstApp = VolunteerApplication::create([
            'user_id' => $user->id,
            'division_choice_id' => $this->division->id,
            'cv_path' => 'cvs/applications/old.pdf',
            'cv_original_name' => 'old.pdf',
            'status' => 'rejected',
            'admin_note' => 'CV kurang lengkap, silakan unggah portofolio.',
        ]);

        $response = $this->actingAs($user)->get('/daftar-relawan');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Volunteer/ApplicationForm')
            ->where('latestApplication.status', 'rejected')
            ->where('latestApplication.admin_note', 'CV kurang lengkap, silakan unggah portofolio.')
        );

        // Re-apply
        $newFile = UploadedFile::fake()->create('new-cv-updated.pdf', 1500, 'application/pdf');
        $reapplyResponse = $this->actingAs($user)->post('/daftar-relawan', [
            'division_choice_id' => $this->division->id,
            'cv_file' => $newFile,
        ]);

        $reapplyResponse->assertRedirect(route('volunteer.apply'));
        $reapplyResponse->assertSessionHas('success');

        // Verify audit trail: 2 application rows exist
        $this->assertEquals(2, VolunteerApplication::where('user_id', $user->id)->count());

        $latestApp = VolunteerApplication::where('user_id', $user->id)->latest('id')->first();
        $this->assertEquals('pending', $latestApp->status);
        $this->assertEquals('new-cv-updated.pdf', $latestApp->cv_original_name);
        $this->assertNull($latestApp->admin_note);
    }
}
