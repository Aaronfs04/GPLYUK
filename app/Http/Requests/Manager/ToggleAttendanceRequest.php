<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;

class ToggleAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isManager();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'registration_id' => ['required', 'integer', 'exists:event_registrations,id'],
            'present' => ['required', 'boolean'],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'registration_id.required' => 'ID Pendaftaran wajib diisi.',
            'registration_id.exists' => 'Data pendaftaran kegiatan tidak ditemukan.',
            'present.required' => 'Status kehadiran harus ditentukan.',
            'present.boolean' => 'Format status kehadiran tidak valid.',
        ];
    }
}
