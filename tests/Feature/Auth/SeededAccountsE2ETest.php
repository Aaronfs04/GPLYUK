<?php

namespace Tests\Feature\Auth;

use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededAccountsE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed real roles, divisions, and user accounts
        $this->seed(RoleSeeder::class);
        $this->seed(DivisionSeeder::class);
        $this->seed(UserSeeder::class);
    }

    /**
     * Skenario 1: Uji Redirect Berdasarkan Peran saat Login
     */
    public function test_skenario_1_seeded_admin_login_redirects_to_kegiatan(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@gplyuk.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.events.index', absolute: false));
    }

    public function test_skenario_1_seeded_sekretaris_login_redirects_to_attendance_portal(): void
    {
        $response = $this->post('/login', [
            'email' => 'sekretaris@gplyuk.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('attendance.portal', absolute: false));
    }

    public function test_skenario_1_seeded_volunteer_login_redirects_to_volunteer_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'volunteer@gplyuk.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('volunteer.dashboard', absolute: false));
    }

    public function test_skenario_1_seeded_pending_login_redirects_to_daftar_relawan(): void
    {
        $response = $this->post('/login', [
            'email' => 'pending@gplyuk.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('volunteer.apply', absolute: false));
    }

    /**
     * Skenario 2: Uji Dynamic Redirection di URL /dashboard
     */
    public function test_skenario_2_dashboard_redirects_each_seeded_role_to_proper_destination(): void
    {
        // 1. Admin -> /admin/dashboard
        $this->post('/login', ['email' => 'admin@gplyuk.com', 'password' => 'password123']);
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('admin.dashboard'));

        $this->post('/logout');

        // 2. Sekretaris -> /manager/dashboard
        $this->post('/login', ['email' => 'sekretaris@gplyuk.com', 'password' => 'password123']);
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('manager.dashboard'));

        $this->post('/logout');

        // 3. Volunteer -> /volunteer/dashboard
        $this->post('/login', ['email' => 'volunteer@gplyuk.com', 'password' => 'password123']);
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('volunteer.dashboard'));

        $this->post('/logout');

        // 4. Pending -> /daftar-relawan
        $this->post('/login', ['email' => 'pending@gplyuk.com', 'password' => 'password123']);
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('volunteer.apply'));
    }

    /**
     * Skenario 3: Uji Pembobolan Hak Akses (Stealth 404 untuk Admin & 403 Forbidden untuk Manager)
     */
    public function test_skenario_3_volunteer_forbidden_from_admin_kegiatan(): void
    {
        $this->post('/login', ['email' => 'volunteer@gplyuk.com', 'password' => 'password123']);

        $response = $this->get('/admin/kegiatan');
        $response->assertStatus(404);
    }

    public function test_skenario_3_volunteer_forbidden_from_portal_presensi(): void
    {
        $this->post('/login', ['email' => 'volunteer@gplyuk.com', 'password' => 'password123']);

        $response = $this->get('/portal/presensi');
        $response->assertStatus(403);
    }

    public function test_skenario_3_pending_forbidden_from_admin_and_portal(): void
    {
        $this->post('/login', ['email' => 'pending@gplyuk.com', 'password' => 'password123']);

        $this->get('/admin/kegiatan')->assertStatus(404);
        $this->get('/portal/presensi')->assertStatus(403);
        $this->get('/dashboard/relawan')->assertStatus(403);
    }

    /**
     * Pencegahan Stale/Cross-Role url.intended (Bug Fix)
     */
    public function test_intended_manager_url_is_discarded_when_volunteer_logs_in(): void
    {
        // 1. Guest visits /portal/presensi, gets redirected to /login, and url.intended is stored
        $this->get('/portal/presensi')->assertRedirect('/login');
        $this->assertEquals(url('/portal/presensi'), session('url.intended'));

        // 2. User logs in as Volunteer
        $response = $this->post('/login', [
            'email' => 'volunteer@gplyuk.com',
            'password' => 'password123',
        ]);

        // 3. User MUST be redirected to volunteer dashboard, NOT to the forbidden /portal/presensi
        $this->assertAuthenticated();
        $response->assertRedirect(route('volunteer.dashboard', absolute: false));

        // 4. Accessing volunteer dashboard must be 200 OK, never 403 Forbidden
        $this->get(route('volunteer.dashboard'))->assertStatus(200);
    }

    /**
     * Skenario 4: Uji Tamu / Guest Protection (Belum Login)
     */
    public function test_skenario_4_guest_protection_stealth_admin_and_redirect_login(): void
    {
        // Admin route returns 404 to obscure its existence from outside attackers
        $this->get('/admin/kegiatan')->assertStatus(404);

        // Other internal routes redirect to login
        $this->get('/portal/presensi')->assertRedirect('/login');
        $this->get('/dashboard/relawan')->assertRedirect('/login');
        $this->get('/daftar-relawan')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
