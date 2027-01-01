<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:verified,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status keputusan transaksi wajib dipilih.',
            'status.in' => 'Status harus berupa verified atau rejected.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ];
    }
}
