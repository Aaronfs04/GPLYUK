<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AwardBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'badge_id' => ['required', 'integer', 'exists:badges,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Relawan penerima badge wajib dipilih.',
            'user_id.exists' => 'Relawan tidak ditemukan.',
            'badge_id.required' => 'Badge wajib dipilih.',
            'badge_id.exists' => 'Badge tidak ditemukan.',
        ];
    }
}
