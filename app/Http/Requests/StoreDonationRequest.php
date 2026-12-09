<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizedPhone = null;

        if ($this->has('whatsapp') && is_string($this->whatsapp)) {
            $phone = preg_replace('/[^0-9+]/', '', trim($this->whatsapp));

            if (str_starts_with($phone, '+62')) {
                $phone = substr($phone, 1);
            } elseif (str_starts_with($phone, '08')) {
                $phone = '628'.substr($phone, 2);
            } elseif (str_starts_with($phone, '8')) {
                $phone = '628'.substr($phone, 1);
            }

            $normalizedPhone = $phone;
        }

        $this->merge([
            'event_id' => $this->event_id === '' ? null : $this->event_id,
            'sender_name' => is_string($this->sender_name) ? trim($this->sender_name) : null,
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : null,
            'whatsapp' => $normalizedPhone,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'sender_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'whatsapp' => ['required', 'string', 'regex:/^628[0-9]{8,12}$/'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'proof_file' => ['required', 'file', 'mimes:pdf,jpg,png', 'max:3072'],
            'is_anonymous' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_id.exists' => 'Kegiatan yang dipilih tidak ditemukan.',
            'sender_name.required' => 'Nama pengirim wajib diisi.',
            'sender_name.max' => 'Nama pengirim maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Nomor WhatsApp harus valid diawali 628 (contoh: 6281234567890).',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'amount.min' => 'Nominal pembayaran minimal Rp 10.000.',
            'proof_file.required' => 'Bukti transfer wajib diunggah.',
            'proof_file.mimes' => 'Bukti transfer harus berformat PDF, JPG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 3 MB.',
        ];
    }
}
