<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use ReflectionMethod;
use Tests\TestCase;

class RegisterRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper untuk memanggil method protected prepareForValidation secara terisolasi.
     */
    private function prepareRequest(array $input): RegisterRequest
    {
        $request = new RegisterRequest;
        $request->initialize($input);

        $reflection = new ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        return $request;
    }

    public function test_authorize_returns_true(): void
    {
        $request = new RegisterRequest;
        $this->assertTrue($request->authorize());
    }

    public function test_normalizes_indonesian_phone_numbers_correctly(): void
    {
        // 1. Format awalan 08...
        $req1 = $this->prepareRequest(['phone_number' => '081234567890']);
        $this->assertEquals('6281234567890', $req1->input('phone_number'));

        // 2. Format awalan +628...
        $req2 = $this->prepareRequest(['phone_number' => '+6289876543210']);
        $this->assertEquals('6289876543210', $req2->input('phone_number'));

        // 3. Format awalan 8...
        $req3 = $this->prepareRequest(['phone_number' => '81122334455']);
        $this->assertEquals('6281122334455', $req3->input('phone_number'));

        // 4. Nomor dengan spasi, strip, dan karakter pemisah
        $req4 = $this->prepareRequest(['phone_number' => ' 0812 - 3456.7890 ']);
        $this->assertEquals('6281234567890', $req4->input('phone_number'));
    }

    public function test_sanitizes_and_lowercases_email_and_trims_name(): void
    {
        $req = $this->prepareRequest([
            'name' => '  Fulan bin Fulan  ',
            'email' => '  FULAN.TEST@GPLYUK.COM  ',
        ]);

        $this->assertEquals('Fulan bin Fulan', $req->input('name'));
        $this->assertEquals('fulan.test@gplyuk.com', $req->input('email'));
    }

    public function test_gracefully_handles_array_payload_injection_without_errors(): void
    {
        $req = $this->prepareRequest([
            'name' => ['Attacker', 'Array'],
            'email' => ['injected@example.com'],
            'phone_number' => ['081234567890'],
        ]);

        // Input bertipe array dinetralkan menjadi null agar validasi menolaknya secara wajar
        $this->assertNull($req->input('name'));
        $this->assertNull($req->input('email'));
        $this->assertNull($req->input('phone_number'));
    }

    public function test_rules_reject_invalid_phone_format(): void
    {
        $rules = (new RegisterRequest)->rules();

        // Bukan awalan 628 (misal 627...)
        $v1 = Validator::make(['phone_number' => '6271234567890'], ['phone_number' => $rules['phone_number']]);
        $this->assertTrue($v1->fails());

        // Terlalu pendek (< 11 digit)
        $v2 = Validator::make(['phone_number' => '628123456'], ['phone_number' => $rules['phone_number']]);
        $this->assertTrue($v2->fails());

        // Terlalu panjang (> 15 digit)
        $v3 = Validator::make(['phone_number' => '6281234567890123'], ['phone_number' => $rules['phone_number']]);
        $this->assertTrue($v3->fails());

        // Format sah (11 s.d. 15 digit diawali 628)
        $v4 = Validator::make(['phone_number' => '6281234567890'], ['phone_number' => $rules['phone_number']]);
        $this->assertFalse($v4->fails());
    }

    public function test_rules_enforce_password_complexity(): void
    {
        $rules = (new RegisterRequest)->rules();

        // 1. Password lemah (tanpa angka & simbol)
        $v1 = Validator::make(
            ['password' => 'Hanyahuruf', 'password_confirmation' => 'Hanyahuruf'],
            ['password' => $rules['password']]
        );
        $this->assertTrue($v1->fails());

        // 2. Password lebih dari 100 karakter (DoS mitigation)
        $longPass = str_repeat('A!1a', 26);
        $v2 = Validator::make(
            ['password' => $longPass, 'password_confirmation' => $longPass],
            ['password' => $rules['password']]
        );
        $this->assertTrue($v2->fails());

        // 3. Password kuat yang valid
        $v3 = Validator::make(
            ['password' => 'SandiKuat#2026', 'password_confirmation' => 'SandiKuat#2026'],
            ['password' => $rules['password']]
        );
        $this->assertFalse($v3->fails());
    }

    public function test_custom_messages_are_in_indonesian(): void
    {
        $messages = (new RegisterRequest)->messages();

        $this->assertArrayHasKey('name.required', $messages);
        $this->assertArrayHasKey('phone_number.regex', $messages);
        $this->assertArrayHasKey('password.min', $messages);
        $this->assertStringContainsString('Nomor WhatsApp', $messages['phone_number.regex']);
    }
}
