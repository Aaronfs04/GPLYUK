<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $normalizedPhone = null;

        if ($this->has('phone_number') && is_string($this->phone_number)) {
            // Hapus karakter non-digit selain tanda tambah di awal
            $phone = trim($this->phone_number);
            $phone = preg_replace('/[^0-9+]/', '', $phone);

            if (str_starts_with($phone, '+62')) {
                $phone = substr($phone, 1); // Buang '+' -> '62...'
            } elseif (str_starts_with($phone, '08')) {
                $phone = '628'.substr($phone, 2);
            } elseif (str_starts_with($phone, '8')) {
                $phone = '628'.substr($phone, 1);
            }

            $normalizedPhone = $phone;
        }

        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : null,
            'name' => is_string($this->name) ? trim($this->name) : null,
            'phone_number' => $normalizedPhone,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone_number' => [
                'required',
                'string',
                'regex:/^628[0-9]{8,12}$/',
                'unique:users,phone_number',
            ],
            'password' => [
                'required',
                'confirmed',
                'max:100',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap tidak boleh lebih dari 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar di sistem.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Nomor WhatsApp harus valid diawali 628 (contoh: 6281234567890) dengan 10-15 digit.',
            'phone_number.unique' => 'Nomor WhatsApp sudah digunakan oleh akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
