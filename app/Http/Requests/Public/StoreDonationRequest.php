<?php

namespace App\Http\Requests\Public;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => is_string($this->type) && $this->type !== '' ? $this->type : 'donation',
            'donor_name' => is_string($this->donor_name) ? trim($this->donor_name) : $this->donor_name,
            'donor_email' => is_string($this->donor_email) ? strtolower(trim($this->donor_email)) : $this->donor_email,
            'donor_wa' => PhoneNumber::normalize($this->donor_wa),
            'message' => is_string($this->message) ? trim($this->message) : $this->message,
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:donation,event_ticket'],
            'event_id' => ['nullable', 'integer', 'exists:events,id', 'required_if:type,event_ticket'],
            'registration_id' => ['nullable', 'integer', 'exists:event_registrations,id'],
            'donor_name' => ['required', 'string', 'max:150'],
            'donor_email' => ['required', 'email', 'max:150'],
            'donor_wa' => ['required', 'string', 'regex:/^628[0-9]{8,12}$/'],
            'is_anonymous' => ['nullable', 'boolean'],
            'amount' => ['required', 'numeric', 'min:10000', 'max:1000000000'],
            'message' => ['nullable', 'string', 'max:500'],
            'proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'Tipe transaksi tidak valid.',
            'event_id.required_if' => 'Pilih kegiatan untuk pembayaran tiket berbayar.',
            'event_id.exists' => 'Kegiatan yang dipilih tidak valid.',
            'donor_name.required' => 'Nama pengirim wajib diisi.',
            'donor_email.required' => 'Email wajib diisi.',
            'donor_email.email' => 'Format email tidak valid.',
            'donor_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'donor_wa.regex' => 'Nomor WhatsApp harus berformat Indonesia yang valid (contoh: 081234567890).',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 10.000.',
            'proof_file.required' => 'Bukti transfer wajib diunggah.',
            'proof_file.mimes' => 'Format bukti transfer harus PDF, JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 3 MB.',
        ];
    }
}
