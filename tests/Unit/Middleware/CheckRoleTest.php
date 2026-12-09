<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\CheckRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CheckRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_redirects_to_login_on_non_admin_routes(): void
    {
        $middleware = new CheckRole;
        $request = Request::create('/portal/presensi', 'GET');

        $response = $middleware->handle($request, function () {
            return response('OK');
        }, 'ketua', 'sekretaris', 'bendahara');

        $this->assertTrue($response->isRedirection());
    }

    public function test_unauthenticated_request_to_admin_aborts_with_404_stealth(): void
    {
        $middleware = new CheckRole;
        $request = Request::create('/admin/kegiatan', 'GET');

        $this->expectException(HttpException::class);

        try {
            $middleware->handle($request, function () {
                return response('OK');
            }, 'admin');
        } catch (HttpException $e) {
            $this->assertEquals(404, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_authorized_role_passes_middleware(): void
    {
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $middleware = new CheckRole;
        $request = Request::create('/admin/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $middleware->handle($request, function ($req) {
            return response('Allowed');
        }, 'admin');

        $this->assertEquals('Allowed', $response->getContent());
    }

    public function test_unauthorized_role_on_admin_aborts_with_404_stealth(): void
    {
        $role = Role::create(['name' => 'Volunteer', 'slug' => 'volunteer']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $middleware = new CheckRole;
        $request = Request::create('/admin/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);

        try {
            $middleware->handle($request, function () {
                return response('Allowed');
            }, 'admin');
        } catch (HttpException $e) {
            $this->assertEquals(404, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_unauthorized_role_on_manager_portal_aborts_with_403(): void
    {
        $role = Role::create(['name' => 'Volunteer', 'slug' => 'volunteer']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $middleware = new CheckRole;
        $request = Request::create('/portal/presensi', 'GET');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);

        try {
            $middleware->handle($request, function () {
                return response('Allowed');
            }, 'ketua', 'sekretaris', 'bendahara');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
            $this->assertEquals('Anda tidak memiliki hak akses untuk halaman ini.', $e->getMessage());
            throw $e;
        }
    }

    public function test_multiple_variadic_roles_are_supported(): void
    {
        $role = Role::create(['name' => 'Sekretaris', 'slug' => 'sekretaris']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $middleware = new CheckRole;
        $request = Request::create('/portal/presensi', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $middleware->handle($request, function () {
            return response('Manager Allowed');
        }, 'admin', 'ketua', 'sekretaris', 'bendahara');

        $this->assertEquals('Manager Allowed', $response->getContent());
    }

    public function test_inactive_user_is_logged_out_and_redirected_to_login(): void
    {
        $role = Role::create(['name' => 'Volunteer', 'slug' => 'volunteer']);
        $user = User::factory()->create(['role_id' => $role->id, 'is_active' => false]);

        $middleware = new CheckRole;
        $request = Request::create('/dashboard/relawan', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $middleware->handle($request, function () {
            return response('Should not reach');
        }, 'volunteer');

        $this->assertTrue($response->isRedirect(route('login')));
    }
}
