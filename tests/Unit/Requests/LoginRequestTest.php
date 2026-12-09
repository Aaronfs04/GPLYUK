<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoginRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorize_returns_true(): void
    {
        $request = new LoginRequest;
        $this->assertTrue($request->authorize());
    }

    public function test_rules_contain_required_email_and_password(): void
    {
        $request = new LoginRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        $this->assertContains('required', $rules['email']);
        $this->assertContains('email', $rules['email']);
        $this->assertContains('required', $rules['password']);
    }

    public function test_messages_are_localized_in_indonesian(): void
    {
        $request = new LoginRequest;
        $messages = $request->messages();

        $this->assertEquals('Email wajib diisi.', $messages['email.required']);
        $this->assertEquals('Format email tidak valid.', $messages['email.email']);
        $this->assertEquals('Kata sandi wajib diisi.', $messages['password.required']);
    }

    public function test_prepare_for_validation_lowercases_and_trims_email(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => '  USER@GPLYUK.COM  ',
            'password' => 'secret',
        ]);

        $reflection = new \ReflectionClass($request);
        $method = $reflection->getMethod('prepareForValidation');
        $method->setAccessible(true);
        $method->invoke($request);

        $this->assertEquals('user@gplyuk.com', $request->input('email'));
    }

    public function test_throttle_key_combines_lowercase_email_and_ip(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'TEST@GPLYUK.COM',
        ], [], [], ['REMOTE_ADDR' => '192.168.1.1']);

        $this->assertEquals('test@gplyuk.com|192.168.1.1', $request->throttleKey());
    }

    public function test_inactive_user_is_logged_out_and_exception_is_thrown(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@gplyuk.com',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'inactive@gplyuk.com',
            'password' => 'password123',
        ]);

        $request->setLaravelSession(session()->driver());

        $this->expectException(ValidationException::class);

        try {
            $request->authenticate();
        } catch (ValidationException $e) {
            $this->assertGuest();
            $this->assertArrayHasKey('email', $e->errors());
            $this->assertStringContainsString('Akun Anda dinonaktifkan oleh administrator.', $e->errors()['email'][0]);
            throw $e;
        }
    }

    public function test_login_request_rate_limiter_throws_validation_exception_on_lockout(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'ratelimit@gplyuk.com',
            'password' => 'wrong',
        ]);

        $request->setLaravelSession(session()->driver());

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($request->throttleKey());
        }

        $this->expectException(ValidationException::class);

        try {
            $request->authenticate();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
            $this->assertStringContainsString('Terlalu banyak upaya login', $e->errors()['email'][0]);
            throw $e;
        }
    }
}
