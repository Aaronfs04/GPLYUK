<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_is_throttled_to_three_attempts_per_hour(): void
    {
        Notification::fake();

        $users = User::factory()->count(4)->create();

        for ($i = 0; $i < 3; $i++) {
            $response = $this->post('/forgot-password', ['email' => $users[$i]->email]);
            $response->assertSessionHasNoErrors();
        }

        // 4th attempt from the same IP must be throttled with HTTP 429
        $response = $this->post('/forgot-password', ['email' => $users[3]->email]);
        $response->assertStatus(429);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token_and_strong_password(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_password_reset_fails_if_password_does_not_meet_complexity(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ]);

            $response->assertSessionHasErrors('password');

            return true;
        });
    }

    public function test_session_kill_switch_purges_sessions_on_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        // Seed active sessions for this user in sessions table
        DB::table('sessions')->insert([
            [
                'id' => 'session_1',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'TestAgent',
                'payload' => 'dummy_payload_1',
                'last_activity' => time(),
            ],
            [
                'id' => 'session_2',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'MobileAgent',
                'payload' => 'dummy_payload_2',
                'last_activity' => time(),
            ],
        ]);

        $this->assertEquals(2, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'ResetSession123!',
                'password_confirmation' => 'ResetSession123!',
            ]);

            // All sessions for this user must be destroyed
            $this->assertEquals(0, DB::table('sessions')->where('user_id', $user->id)->count());

            return true;
        });
    }
}
