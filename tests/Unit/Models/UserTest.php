<?php

namespace Tests\Unit\Models;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_user_implements_must_verify_email(): void
    {
        $user = new User;
        $this->assertInstanceOf(MustVerifyEmail::class, $user);
    }

    public function test_user_has_role_method_with_string_and_array(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $volunteerRole = Role::where('slug', 'volunteer')->first();

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => 'secret',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $volunteer = User::create([
            'name' => 'Volunteer User',
            'email' => 'volunteer@test.com',
            'password' => 'secret',
            'role_id' => $volunteerRole->id,
            'is_active' => true,
        ]);

        // String checks
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($admin->hasRole('volunteer'));
        $this->assertTrue($volunteer->hasRole('volunteer'));
        $this->assertFalse($volunteer->hasRole('admin'));

        // Array checks
        $this->assertTrue($admin->hasRole(['admin', 'ketua']));
        $this->assertFalse($volunteer->hasRole(['admin', 'ketua']));
        $this->assertTrue($volunteer->hasRole(['volunteer', 'pending']));
    }

    public function test_is_manager_helper(): void
    {
        $roles = [
            'admin' => true,
            'ketua' => true,
            'sekretaris' => true,
            'bendahara' => true,
            'volunteer' => false,
            'pending' => false,
        ];

        foreach ($roles as $slug => $expected) {
            $role = Role::where('slug', $slug)->first();
            $user = new User(['role_id' => $role->id]);
            $user->setRelation('role', $role);

            $this->assertEquals($expected, $user->isManager(), "Role {$slug} isManager check failed.");
        }
    }

    public function test_can_manage_all_divisions_helper(): void
    {
        $roles = [
            'admin' => true,
            'ketua' => true,
            'sekretaris' => false,
            'bendahara' => false,
            'volunteer' => false,
            'pending' => false,
        ];

        foreach ($roles as $slug => $expected) {
            $role = Role::where('slug', $slug)->first();
            $user = new User(['role_id' => $role->id]);
            $user->setRelation('role', $role);

            $this->assertEquals($expected, $user->canManageAllDivisions(), "Role {$slug} canManageAllDivisions check failed.");
        }
    }

    public function test_can_manage_division_for_scoped_managers(): void
    {
        $sekretarisRole = Role::where('slug', 'sekretaris')->first();
        $sekretaris = User::create([
            'name' => 'Sekretaris DPI',
            'email' => 'sekretaris@test.com',
            'password' => 'secret',
            'role_id' => $sekretarisRole->id,
            'is_active' => true,
        ]);

        // Buat 2 divisi: Divisi A dibawahi sekretaris, Divisi B tidak
        $divisiA = Division::create(['name' => 'Divisi Acara', 'slug' => 'acara', 'manager_id' => $sekretaris->id]);
        $divisiB = Division::create(['name' => 'Divisi Logistik', 'slug' => 'logistik', 'manager_id' => null]);

        $this->assertTrue($sekretaris->canManageDivision($divisiA->id));
        $this->assertFalse($sekretaris->canManageDivision($divisiB->id));

        // Admin dan Ketua selalu return true untuk divisi manapun
        $adminRole = Role::where('slug', 'admin')->first();
        $admin = User::create([
            'name' => 'Admin Super',
            'email' => 'admin_super@test.com',
            'password' => 'secret',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->assertTrue($admin->canManageDivision($divisiA->id));
        $this->assertTrue($admin->canManageDivision($divisiB->id));
        $this->assertFalse($sekretaris->canManageDivision(null));
        $this->assertTrue($admin->canManageDivision(null));
    }
}
