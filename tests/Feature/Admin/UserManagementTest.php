<?php

namespace Tests\Feature\Admin;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $roles = [];
    private array $divisions = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'ketua', 'sekretaris', 'bendahara', 'volunteer', 'pending'] as $slug) {
            $this->roles[$slug] = Role::create([
                'name' => ucfirst($slug),
                'slug' => $slug,
            ]);
        }

        foreach (['acara', 'logistik', 'humas'] as $slug) {
            $this->divisions[$slug] = Division::create([
                'name' => 'Divisi '.ucfirst($slug),
                'slug' => $slug,
            ]);
        }

        $this->admin = User::factory()->create([
            'role_id' => $this->roles['admin']->id,
            'email' => 'admin@gplyuk.com',
        ]);
    }

    public function test_guest_accessing_admin_users_returns_404_stealth(): void
    {
        $this->get('/admin/users')->assertStatus(404);
        $this->post('/admin/users/managers', [])->assertStatus(404);
        $this->patch('/admin/users/1/toggle-active')->assertStatus(404);
    }

    public function test_non_admin_accessing_admin_users_returns_404_stealth(): void
    {
        $volunteer = User::factory()->create(['role_id' => $this->roles['volunteer']->id]);

        $this->actingAs($volunteer)->get('/admin/users')->assertStatus(404);
        $this->actingAs($volunteer)->post('/admin/users/managers', [])->assertStatus(404);
        $this->actingAs($volunteer)->patch('/admin/users/1/toggle-active')->assertStatus(404);
    }

    public function test_admin_can_view_users_index_with_props(): void
    {
        User::factory()->count(5)->create(['role_id' => $this->roles['volunteer']->id]);

        $response = $this->actingAs($this->admin)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->has('users.data')
            ->has('divisions', 3)
            ->has('roles', 6)
            ->has('filters')
        );
    }

    public function test_admin_can_filter_users_by_role_and_search(): void
    {
        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'role_id' => $this->roles['volunteer']->id,
        ]);

        User::factory()->create([
            'name' => 'Siti Sekretaris',
            'email' => 'siti@example.com',
            'role_id' => $this->roles['sekretaris']->id,
        ]);

        // Filter by role
        $response = $this->actingAs($this->admin)->get('/admin/users?role=sekretaris');
        $response->assertInertia(fn (Assert $page) => $page
            ->where('users.total', 1)
            ->where('users.data.0.name', 'Siti Sekretaris')
        );

        // Filter by search
        $response = $this->actingAs($this->admin)->get('/admin/users?search=Budi');
        $response->assertInertia(fn (Assert $page) => $page
            ->where('users.total', 1)
            ->where('users.data.0.name', 'Budi Santoso')
        );
    }

    public function test_admin_can_create_manager_and_assign_divisions_atomically(): void
    {
        $acara = $this->divisions['acara'];
        $humas = $this->divisions['humas'];

        $response = $this->actingAs($this->admin)->post('/admin/users/managers', [
            'name' => 'Manager Baru',
            'email' => 'sekretaris.baru@gplyuk.com',
            'phone_number' => '081298765432',
            'password' => 'SecurePass123!',
            'role_slug' => 'sekretaris',
            'division_ids' => [$acara->id, $humas->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify user created with normalized phone and verified email
        $manager = User::where('email', 'sekretaris.baru@gplyuk.com')->first();
        $this->assertNotNull($manager);
        $this->assertNotNull($manager->email_verified_at);
        $this->assertEquals('6281298765432', $manager->phone_number);
        $this->assertEquals($this->roles['sekretaris']->id, $manager->role_id);
        $this->assertTrue($manager->is_active);

        // Verify newly created manager can immediately access attendance portal without /verify-email trap
        $this->actingAs($manager)->get('/portal/presensi')->assertOk();

        // Verify divisions.manager_id updated
        $this->assertEquals($manager->id, $acara->fresh()->manager_id);
        $this->assertEquals($manager->id, $humas->fresh()->manager_id);
    }

    public function test_admin_can_toggle_user_active_status(): void
    {
        $volunteer = User::factory()->create([
            'role_id' => $this->roles['volunteer']->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/users/{$volunteer->id}/toggle-active");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertFalse($volunteer->fresh()->is_active);

        // Toggle back to active
        $this->actingAs($this->admin)->patch("/admin/users/{$volunteer->id}/toggle-active");
        $this->assertTrue($volunteer->fresh()->is_active);
    }

    public function test_session_kill_switch_purges_sessions_when_user_is_deactivated(): void
    {
        $volunteer = User::factory()->create([
            'role_id' => $this->roles['volunteer']->id,
            'is_active' => true,
        ]);

        // Seed active sessions in database
        DB::table('sessions')->insert([
            'id' => 'sess_active_volunteer',
            'user_id' => $volunteer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Browser',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $this->assertEquals(1, DB::table('sessions')->where('user_id', $volunteer->id)->count());

        // Deactivate user
        $this->actingAs($this->admin)->patch("/admin/users/{$volunteer->id}/toggle-active");

        // Sessions MUST be purged
        $this->assertEquals(0, DB::table('sessions')->where('user_id', $volunteer->id)->count());
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $response = $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/toggle-active");

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_can_create_ketua_without_divisions_and_without_overwriting_existing_managers(): void
    {
        $existingSekretaris = User::factory()->create(['role_id' => $this->roles['sekretaris']->id]);
        $acara = $this->divisions['acara'];
        $acara->update(['manager_id' => $existingSekretaris->id]);

        $response = $this->actingAs($this->admin)->post('/admin/users/managers', [
            'name' => 'Ketua Umum Baru',
            'email' => 'ketua.baru@gplyuk.com',
            'phone_number' => '081234567000',
            'password' => 'SecurePass123!',
            'role_slug' => 'ketua',
            'division_ids' => [],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $ketua = User::where('email', 'ketua.baru@gplyuk.com')->firstOrFail();
        $this->assertEquals($this->roles['ketua']->id, $ketua->role_id);
        $this->assertNull($ketua->division_id);
        $this->assertNotNull($ketua->email_verified_at);

        // Existing division manager must NOT be overwritten
        $this->assertEquals($existingSekretaris->id, $acara->fresh()->manager_id);
    }
}

