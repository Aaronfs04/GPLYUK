<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Public\StoreDonationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreDonationRequestTest extends TestCase
{
    use RefreshDatabase;

    private function invokePrepare(array $payload): StoreDonationRequest
    {
        $request = StoreDonationRequest::create('/donasi', 'POST', $payload);
        $method = (new \ReflectionClass($request))->getMethod('prepareForValidation');
        $method->setAccessible(true);
        $method->invoke($request);

        return $request;
    }

    private function validPngUpload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'proof.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    public function test_authorize_returns_true(): void
    {
        $this->assertTrue((new StoreDonationRequest)->authorize());
    }

    public function test_prepare_for_validation_normalizes_fields_and_phone_prefixes(): void
    {
        $cases = [
            ['0812-3456-7890', '6281234567890'],
            ['+62 812 3456 7890', '6281234567890'],
            ['81234567890', '6281234567890'],
        ];

        foreach ($cases as [$inputWa, $expectedWa]) {
            $request = $this->invokePrepare([
                'type' => '',
                'donor_name' => '  Budi Santoso  ',
                'donor_email' => '  BUDI@EXAMPLE.COM  ',
                'donor_wa' => $inputWa,
                'message' => '  Semangat hijau!  ',
            ]);

            $this->assertSame('donation', $request->input('type'));
            $this->assertSame('Budi Santoso', $request->input('donor_name'));
            $this->assertSame('budi@example.com', $request->input('donor_email'));
            $this->assertSame($expectedWa, $request->input('donor_wa'));
            $this->assertSame('Semangat hijau!', $request->input('message'));
        }
    }

    public function test_rules_reject_invalid_amount_event_ticket_without_event_wa_and_proof_file(): void
    {
        $rules = (new StoreDonationRequest)->rules();

        $invalidPayload = [
            'type' => 'event_ticket',
            'donor_name' => 'Budi',
            'donor_email' => 'budi@example.com',
            'donor_wa' => '12345',
            'amount' => 5000,
            'proof_file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ];

        $validator = Validator::make($invalidPayload, $rules);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('event_id'));
        $this->assertTrue($validator->errors()->has('donor_wa'));
        $this->assertTrue($validator->errors()->has('amount'));
        $this->assertTrue($validator->errors()->has('proof_file'));

        $oversizedValidator = Validator::make([
            'type' => 'donation',
            'donor_name' => 'Budi',
            'donor_email' => 'budi@example.com',
            'donor_wa' => '6281234567890',
            'amount' => 10000,
            'proof_file' => UploadedFile::fake()->create('big.pdf', 3073, 'application/pdf'),
        ], $rules);

        $this->assertTrue($oversizedValidator->fails());
        $this->assertTrue($oversizedValidator->errors()->has('proof_file'));

        $validValidator = Validator::make([
            'type' => 'donation',
            'donor_name' => 'Budi',
            'donor_email' => 'budi@example.com',
            'donor_wa' => '6281234567890',
            'amount' => 10000,
            'proof_file' => $this->validPngUpload(),
        ], $rules);

        $this->assertFalse($validValidator->fails());
    }
}
