<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'location_type' => ['required', 'in:physical,virtual'],
            'category' => ['required', 'in:public,internal'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'quota' => ['required', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'is_featured' => ['nullable', 'boolean'],
            'form_schema' => ['nullable', 'array'],
            'form_schema.*.id' => ['required_with:form_schema', 'string'],
            'form_schema.*.label' => ['required_with:form_schema', 'string'],
            'form_schema.*.type' => ['required_with:form_schema', 'in:text,textarea,select'],
            'form_schema.*.required' => ['nullable', 'boolean'],
            'form_schema.*.options' => ['nullable', 'array'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->boolean('is_featured')) {
                $eventId = $this->route('event') instanceof Event ? $this->route('event')->id : $this->route('event');
                $count = Event::where('is_featured', true)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->when($eventId, fn ($q) => $q->where('id', '!=', $eventId))
                    ->count();

                if ($count >= 2) {
                    $validator->errors()->add('is_featured', 'Maksimal hanya 2 kegiatan yang dapat dijadikan Featured Event aktif.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'location_type.required' => 'Tipe lokasi wajib dipilih (physical/virtual).',
            'category.required' => 'Kategori kegiatan wajib dipilih (public/internal).',
            'start_at.required' => 'Waktu mulai kegiatan wajib diisi.',
            'end_at.required' => 'Waktu selesai kegiatan wajib diisi.',
            'end_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'quota.required' => 'Kuota peserta wajib diisi minimal 1 orang.',
            'quota.min' => 'Kuota peserta minimal 1 orang.',
            'banner_file.mimes' => 'Format file banner harus berformat jpg, jpeg, png, atau webp.',
            'banner_file.max' => 'Ukuran file banner maksimal 3 MB.',
        ];
    }
}
