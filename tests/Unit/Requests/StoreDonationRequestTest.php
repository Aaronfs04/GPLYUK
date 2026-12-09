<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreDonationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use ReflectionMethod;
use Tests\TestCase;

class StoreDonationRequestTest extends TestCase
{
    private function prepareRequest(array $input): StoreDonationRequest
    {
        $request = new StoreDonationRequest;
        $request->initialize($input);

        $reflection = new ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        return $request;
    }

    public function test_normalizes_whatsapp_and_sanitizes_sender_and_email(): void
    {
        $req = $this->prepareRequest([
            'sender_name' => '  Budi Santoso  ',
            'email' => '  BUDI@Example.com ',
            'whatsapp' => '0812-3456-7890',
            'event_id' => '',
        ]);

        $this->assertSame('Budi Santoso', $req->input('sender_name'));
        $this->assertSame('budi@example.com', $req->input('email'));
        $this->assertSame('6281234567890', $req->input('whatsapp'));
        $this->assertNull($req->input('event_id'));
    }

    public function test_rejects_amount_below_minimum_and_invalid_proof_mime(): void
    {
        $rules = (new StoreDonationRequest)->rules();
        // Skip exists:events,id DB check in pure unit test by passing null event_id
        $validator = Validator::make([
            'event_id' => null,
            'sender_name' => 'Budi',
            'email' => 'budi@example.com',
            'whatsapp' => '6281234567890',
            'amount' => 5000,
            'proof_file' => UploadedFile::fake()->create('script.php', 100, 'application/x-php'),
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('amount', $validator->errors()->toArray());
        $this->assertArrayHasKey('proof_file', $validator->errors()->toArray());
    }
}
