<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaSharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_shares_null_user_in_inertia(): void
    {
        $response = $this->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
        );
    }

    public function test_authenticated_user_shares_role_and_division_in_inertia(): void
    {
        $role = Role::create(['name' => 'Volunteer', 'slug' => 'volunteer']);
        $division = Division::create(['name' => 'Divisi Acara', 'slug' => 'acara']);

        $user = User::factory()->create([
            'role_id' => $role->id,
            'division_id' => $division->id,
        ]);

        $response = $this->actingAs($user)->get('/dashboard/relawan');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $user->id)
            ->where('auth.user.name', $user->name)
            ->where('auth.user.email', $user->email)
            ->where('auth.user.role.slug', 'volunteer')
            ->where('auth.user.division.slug', 'acara')
        );
    }
}
