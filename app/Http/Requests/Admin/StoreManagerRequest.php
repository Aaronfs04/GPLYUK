<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreManagerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $normalizedPhone = null;

        if (is_string($this->phone_number)) {
            $cleaned = preg_replace('/[^0-9]/', '', $this->phone_number);

            if (str_starts_with($cleaned, '08')) {
                $normalizedPhone = '628'.substr($cleaned, 2);
            } elseif (str_starts_with($cleaned, '628')) {
                $normalizedPhone = $cleaned;
            } elseif (str_starts_with($cleaned, '8')) {
                $normalizedPhone = '628'.substr($cleaned, 1);
            } else {
                $normalizedPhone = $cleaned;
            }
        }

        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
            'phone_number' => $normalizedPhone,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isKetua = $this->input('role_slug') === 'ketua';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'regex:/^628[0-9]{8,12}$/', 'unique:users,phone_number'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'max:100'],
            'role_slug' => ['required', 'string', 'in:ketua,sekretaris,bendahara'],
            'division_ids' => $isKetua ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'division_ids.*' => ['integer', 'exists:divisions,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar dalam sistem.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Nomor WhatsApp harus berformat Indonesia yang valid (contoh: 08123456789 atau 628123456789).',
            'phone_number.unique' => 'Nomor WhatsApp sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'role_slug.required' => 'Peran Manager wajib dipilih.',
            'role_slug.in' => 'Peran Manager harus berupa Ketua, Sekretaris, atau Bendahara.',
            'division_ids.required' => 'Minimal pilih 1 divisi yang dibawahi.',
            'division_ids.min' => 'Minimal pilih 1 divisi yang dibawahi.',
            'division_ids.*.exists' => 'Divisi yang dipilih tidak valid.',
        ];
    }
}

