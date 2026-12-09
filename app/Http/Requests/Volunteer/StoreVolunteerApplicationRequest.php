<?php

namespace App\Http\Requests\Volunteer;

use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;

class StoreVolunteerApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null 
            && $this->user()->hasRole('pending') 
            && $this->user()->hasVerifiedEmail();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'division_choice_id' => ['required', 'integer', 'exists:divisions,id'],
            'cv_file' => ['required', 'file', 'mimes:pdf,jpg,png,webp', 'max:3072'],
            'extra_fields' => ['nullable', 'array'],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'division_choice_id.required' => 'Pilihan divisi wajib diisi.',
            'division_choice_id.exists' => 'Divisi yang dipilih tidak valid.',
            'cv_file.required' => 'Berkas CV wajib diunggah.',
            'cv_file.file' => 'Berkas CV harus berupa file yang valid.',
            'cv_file.mimes' => 'Format berkas CV harus berupa PDF, JPG, PNG, atau WEBP.',
            'cv_file.max' => 'Ukuran berkas CV maksimal 3 MB.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->user()) {
                $hasPending = VolunteerApplication::where('user_id', $this->user()->id)
                    ->where('status', 'pending')
                    ->exists();

                if ($hasPending) {
                    $validator->errors()->add('cv_file', 'Anda sudah memiliki pendaftaran relawan yang sedang dalam peninjauan admin.');
                }
            }
        });
    }
}
