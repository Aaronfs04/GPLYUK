<?php

namespace App\Http\Requests\Admin\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'cover_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'status' => ['required', 'in:draft,published'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'content.required' => 'Konten artikel wajib diisi.',
            'cover_file.mimes' => 'Format file sampul harus berformat jpg, jpeg, png, atau webp.',
            'cover_file.max' => 'Ukuran file sampul maksimal 3 MB.',
            'pdf_file.mimes' => 'File lampiran paper riset harus berformat PDF.',
            'pdf_file.max' => 'Ukuran file PDF paper riset maksimal 5 MB.',
            'status.in' => 'Status artikel harus berupa draft atau published.',
        ];
    }
}
