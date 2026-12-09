<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacRedirectionTest extends TestCase
{
    use RefreshDatabase;

    private array $roles = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'ketua', 'sekretaris', 'bendahara', 'volunteer', 'pending'] as $slug) {
            $this->roles[$slug] = Role::create([
                'name' => ucfirst($slug),
                'slug' => $slug,
            ]);
        }
    }

    public function test_unauthenticated_user_accessing_admin_receives_404_stealth(): void
    {
        $response = $this->get('/admin/kegiatan');
        $response->assertStatus(404);
    }

    public function test_admin_can_access_admin_kegiatan(): void
    {
        $admin = User::factory()->create(['role_id' => $this->roles['admin']->id]);

        $response = $this->actingAs($admin)->get('/admin/kegiatan');
        $response->assertStatus(200);
    }

    public function test_admin_dashboard_alias_redirects_to_kegiatan(): void
    {
        $admin = User::factory()->create(['role_id' => $this->roles['admin']->id]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertRedirect(route('admin.events.index'));
    }

    public function test_non_admin_cannot_access_admin_and_receives_404_stealth(): void
    {
        $volunteer = User::factory()->create(['role_id' => $this->roles['volunteer']->id]);

        $response = $this->actingAs($volunteer)->get('/admin/kegiatan');
        $response->assertStatus(404);
    }

    public function test_managers_can_access_attendance_portal(): void
    {
        foreach (['admin', 'ketua', 'sekretaris', 'bendahara'] as $slug) {
            $manager = User::factory()->create(['role_id' => $this->roles[$slug]->id]);

            $response = $this->actingAs($manager)->get('/portal/presensi');
            $response->assertStatus(200);
        }
    }

    public function test_volunteer_and_pending_cannot_access_attendance_portal_and_receive_403(): void
    {
        foreach (['volunteer', 'pending'] as $slug) {
            $user = User::factory()->create(['role_id' => $this->roles[$slug]->id]);

            $response = $this->actingAs($user)->get('/portal/presensi');
            $response->assertStatus(403);
        }
    }

    public function test_volunteer_can_access_volunteer_dashboard(): void
    {
        $volunteer = User::factory()->create(['role_id' => $this->roles['volunteer']->id]);

        $response = $this->actingAs($volunteer)->get('/dashboard/relawan');
        $response->assertStatus(200);
    }

    public function test_pending_user_can_access_daftar_relawan(): void
    {
        $pending = User::factory()->create(['role_id' => $this->roles['pending']->id]);

        $response = $this->actingAs($pending)->get('/daftar-relawan');
        $response->assertStatus(200);
    }

    public function test_dashboard_redirects_admin_to_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role_id' => $this->roles['admin']->id]);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_dashboard_redirects_manager_to_manager_dashboard(): void
    {
        $ketua = User::factory()->create(['role_id' => $this->roles['ketua']->id]);

        $response = $this->actingAs($ketua)->get('/dashboard');
        $response->assertRedirect(route('manager.dashboard'));
    }

    public function test_dashboard_redirects_volunteer_to_volunteer_dashboard(): void
    {
        $volunteer = User::factory()->create(['role_id' => $this->roles['volunteer']->id]);

        $response = $this->actingAs($volunteer)->get('/dashboard');
        $response->assertRedirect(route('volunteer.dashboard'));
    }

    public function test_dashboard_redirects_pending_to_volunteer_apply(): void
    {
        $pending = User::factory()->create(['role_id' => $this->roles['pending']->id]);

        $response = $this->actingAs($pending)->get('/dashboard');
        $response->assertRedirect(route('volunteer.apply'));
    }

    public function test_login_redirects_users_to_role_specific_destination(): void
    {
        $admin = User::factory()->create([
            'role_id' => $this->roles['admin']->id,
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.events.index', absolute: false));
    }
}
