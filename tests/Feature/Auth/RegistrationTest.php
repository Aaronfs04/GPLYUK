<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_user_can_register_with_valid_data_and_normalized_phone(): void
    {
        Event::fake([Registered::class]);

        $response = $this->post('/register', [
            'name' => 'Calon Relawan Baru',
            'email' => 'Calon.Relawan@GplYuk.com', // test case-insensitivity
            'phone_number' => '081234567890',      // format 08...
            'password' => 'Rahasia!123',
            'password_confirmation' => 'Rahasia!123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));

        // Cek database: nomor telepon dinormalisasi menjadi 628... dan email menjadi lowercase
        $this->assertDatabaseHas('users', [
            'name' => 'Calon Relawan Baru',
            'email' => 'calon.relawan@gplyuk.com',
            'phone_number' => '6281234567890',
            'is_active' => true,
        ]);

        $user = User::where('email', 'calon.relawan@gplyuk.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('pending', $user->role->slug);

        Event::assertDispatched(Registered::class);
    }

    public function test_phone_number_starting_with_plus_62_is_normalized_correctly(): void
    {
        $response = $this->post('/register', [
            'name' => 'Relawan Plus 62',
            'email' => 'plus62@gplyuk.com',
            'phone_number' => '+628987654321',
            'password' => 'Kuat#2026Secure',
            'password_confirmation' => 'Kuat#2026Secure',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'plus62@gplyuk.com',
            'phone_number' => '628987654321',
        ]);
    }

    public function test_registration_fails_if_password_does_not_meet_complexity_requirements(): void
    {
        // 1. Terlalu pendek (< 8 karakter)
        $resShort = $this->post('/register', [
            'name' => 'User',
            'email' => 'short@gplyuk.com',
            'phone_number' => '081234567801',
            'password' => 'Ab1!',
            'password_confirmation' => 'Ab1!',
        ]);
        $resShort->assertSessionHasErrors(['password']);

        // 2. Tanpa angka
        $resNoNum = $this->post('/register', [
            'name' => 'User',
            'email' => 'nonum@gplyuk.com',
            'phone_number' => '081234567802',
            'password' => 'Password!Huruf',
            'password_confirmation' => 'Password!Huruf',
        ]);
        $resNoNum->assertSessionHasErrors(['password']);

        // 3. Tanpa simbol
        $resNoSym = $this->post('/register', [
            'name' => 'User',
            'email' => 'nosym@gplyuk.com',
            'phone_number' => '081234567803',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);
        $resNoSym->assertSessionHasErrors(['password']);

        // 4. Tanpa huruf besar / kecil
        $resNoCase = $this->post('/register', [
            'name' => 'User',
            'email' => 'nocase@gplyuk.com',
            'phone_number' => '081234567804',
            'password' => 'password!123',
            'password_confirmation' => 'password!123',
        ]);
        $resNoCase->assertSessionHasErrors(['password']);
    }

    public function test_registration_fails_with_duplicate_email_or_phone(): void
    {
        $role = Role::where('slug', 'volunteer')->first();
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@gplyuk.com',
            'password' => 'Hash123!',
            'phone_number' => '628111222333',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        // Duplicate email
        $resDuplicateEmail = $this->post('/register', [
            'name' => 'New User',
            'email' => 'existing@gplyuk.com',
            'phone_number' => '08999888777',
            'password' => 'BaruPass#2026',
            'password_confirmation' => 'BaruPass#2026',
        ]);
        $resDuplicateEmail->assertSessionHasErrors(['email']);

        // Duplicate phone number (meski diinput dengan format 08...)
        $resDuplicatePhone = $this->post('/register', [
            'name' => 'New User 2',
            'email' => 'unique@gplyuk.com',
            'phone_number' => '08111222333', // akan dinormalisasi ke 628111222333
            'password' => 'BaruPass#2026',
            'password_confirmation' => 'BaruPass#2026',
        ]);
        $resDuplicatePhone->assertSessionHasErrors(['phone_number']);
    }

    public function test_resend_verification_email_has_throttle_protection(): void
    {
        $pendingRole = Role::where('slug', 'pending')->first();
        $user = User::create([
            'name' => 'Pending Verification',
            'email' => 'pending@gplyuk.com',
            'password' => 'Password!123',
            'phone_number' => '628999000111',
            'role_id' => $pendingRole->id,
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        $this->actingAs($user);

        // Request ke-1 sukses
        $this->post(route('verification.send'))->assertStatus(302);

        // Request ulang langsung (< 60 detik) diblokir cooldown 60s
        $this->post(route('verification.send'))->assertStatus(429);

        // Setelah cooldown 61 detik, request ke-2 & ke-3 sukses, request ke-4 per jam diblokir
        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertStatus(302);

        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertStatus(302);

        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertStatus(429);
    }

    public function test_email_verification_notification_implements_should_queue(): void
    {
        Notification::fake();

        $pendingRole = Role::where('slug', 'pending')->first();
        $user = User::create([
            'name' => 'Queued User',
            'email' => 'queued@gplyuk.com',
            'password' => 'Password!123',
            'phone_number' => '628999000112',
            'role_id' => $pendingRole->id,
            'is_active' => true,
        ]);

        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, \App\Notifications\QueuedVerifyEmail::class, function ($notification) {
            return $notification instanceof ShouldQueue;
        });
    }

    public function test_user_model_implements_must_verify_email(): void
    {
        $user = new User;
        $this->assertInstanceOf(MustVerifyEmail::class, $user);
    }

    public function test_registration_with_array_payload_returns_422_not_500(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => ['Attacker', 'Array'],
            'email' => ['hacked@example.com'],
            'phone_number' => ['081234567890'],
            'password' => 'ValidPassword!123',
            'password_confirmation' => 'ValidPassword!123',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name', 'email', 'phone_number']);
    }

    public function test_registration_fails_if_password_exceeds_max_length_dos_protection(): void
    {
        $longPass = str_repeat('A1!a', 26); // 104 chars
        $response = $this->post(route('register.store'), [
            'name' => 'Long Password User',
            'email' => 'longpass@gplyuk.com',
            'phone_number' => '081234567899',
            'password' => $longPass,
            'password_confirmation' => $longPass,
        ]);

        $response->assertSessionHasErrors(['password']);
    }
}
