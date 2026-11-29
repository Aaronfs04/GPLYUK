<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Admin\StoreManagerRequest;
use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreManagerRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
    }

    public function test_guest_is_unauthorized(): void
    {
        $request = new StoreManagerRequest;
        $this->assertFalse($request->authorize());
    }

    public function test_non_admin_is_unauthorized(): void
    {
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);
        $volunteer = User::factory()->create(['role_id' => $volunteerRole->id]);

        $request = new StoreManagerRequest;
        $request->setUserResolver(fn () => $volunteer);

        $this->assertFalse($request->authorize());
    }

    public function test_admin_is_authorized(): void
    {
        $request = new StoreManagerRequest;
        $request->setUserResolver(fn () => $this->admin);

        $this->assertTrue($request->authorize());
    }

    public function test_phone_number_is_normalized_correctly(): void
    {
        $request = StoreManagerRequest::create('/admin/users/managers', 'POST', [
            'name' => '  Manager Baru  ',
            'email' => '  MANAGER@GPLYUK.COM  ',
            'phone_number' => '0812-3456-7890',
            'password' => 'Password123!',
            'role_slug' => 'sekretaris',
            'division_ids' => [1],
        ]);

        $reflection = new \ReflectionClass($request);
        $method = $reflection->getMethod('prepareForValidation');
        $method->setAccessible(true);
        $method->invoke($request);

        $this->assertEquals('Manager Baru', $request->input('name'));
        $this->assertEquals('manager@gplyuk.com', $request->input('email'));
        $this->assertEquals('6281234567890', $request->input('phone_number'));
    }

    public function test_validation_rules_require_valid_role_and_divisions(): void
    {
        Division::create(['name' => 'Acara', 'slug' => 'acara']);

        $request = new StoreManagerRequest;
        $rules = $request->rules();

        $validator = Validator::make([
            'name' => '',
            'email' => 'invalid-email',
            'phone_number' => '123',
            'password' => 'simple',
            'role_slug' => 'invalid_role',
            'division_ids' => [9999],
        ], $rules);

        $this->assertTrue($validator->fails());
        $errors = $validator->errors();

        $this->assertTrue($errors->has('name'));
        $this->assertTrue($errors->has('email'));
        $this->assertTrue($errors->has('phone_number'));
        $this->assertTrue($errors->has('password'));
        $this->assertTrue($errors->has('role_slug'));
        $this->assertTrue($errors->has('division_ids.0'));
    }
}
