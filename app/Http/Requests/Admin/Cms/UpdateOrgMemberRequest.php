<?php

namespace App\Http\Requests\Admin\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrgMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'division' => ['required', 'string', 'max:255'],
            'period' => ['required', 'string', 'max:50'],
            'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'social_links' => ['nullable', 'array'],
            'social_links.instagram' => ['nullable', 'string', 'max:255'],
            'social_links.linkedin' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama anggota wajib diisi.',
            'position.required' => 'Jabatan wajib diisi.',
            'division.required' => 'Divisi wajib diisi.',
            'period.required' => 'Periode kepengurusan wajib diisi.',
            'photo_file.mimes' => 'Format foto harus berupa jpg, jpeg, png, atau webp.',
            'photo_file.max' => 'Ukuran foto maksimal 3 MB.',
        ];
    }
}
