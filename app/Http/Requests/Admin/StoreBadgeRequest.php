<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'image_file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'min_attendance' => ['required', 'integer', 'min:0', 'max:1000'],
            'reward_points' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama badge wajib diisi.',
            'description.required' => 'Deskripsi badge wajib diisi.',
            'image_file.required' => 'Ikon/gambar badge wajib diunggah.',
            'image_file.mimes' => 'Gambar badge harus berformat PNG, JPG, JPEG, atau WEBP (SVG tidak diizinkan).',
            'image_file.max' => 'Ukuran gambar badge maksimal 3 MB.',
            'min_attendance.integer' => 'Minimal kehadiran harus berupa angka bulat.',
            'reward_points.integer' => 'Poin reward harus berupa angka bulat.',
        ];
    }
}
