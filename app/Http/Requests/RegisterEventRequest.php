<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class RegisterEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only guests, volunteers, and DPI managers may register via Door 1 / Door 2
        if ($this->user() && $this->user()->hasRole(['pending', 'admin'])) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $isGuest = ! $this->user();

        $rules = [
            'commitment_agreed' => ['required', 'accepted'],
            'answers' => ['nullable', 'array'],
        ];

        if ($isGuest) {
            $rules['guest_name'] = ['required', 'string', 'max:255'];
            $rules['guest_email'] = ['required', 'email', 'max:255'];
            $rules['guest_wa'] = ['required', 'string', 'regex:/^(\+?62|08)[0-9]{8,13}$/'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $event = $this->route('event');
            if (! ($event instanceof Event)) {
                $event = Event::where('slug', $event)->first();
            }

            if (! $event) {
                return;
            }

            // Guest can only register for public events
            if (! $this->user() && $event->category !== 'public') {
                $validator->errors()->add('category', 'Kegiatan internal hanya dapat diikuti oleh relawan terdaftar.');
                return;
            }

            // Validate custom form_schema questions
            $schema = $event->form_schema ?? [];
            $answers = $this->input('answers', []);

            if (is_array($schema)) {
                foreach ($schema as $field) {
                    $fieldId = $field['id'] ?? null;
                    $label = $field['label'] ?? 'Pertanyaan';
                    $isRequired = ! empty($field['required']);
                    $type = $field['type'] ?? 'text';
                    $options = $field['options'] ?? [];

                    if (! $fieldId) {
                        continue;
                    }

                    $value = $answers[$fieldId] ?? null;

                    if ($isRequired && ($value === null || $value === '')) {
                        $validator->errors()->add("answers.{$fieldId}", "Pertanyaan '{$label}' wajib diisi.");
                        continue;
                    }

                    if ($value !== null && $value !== '' && $type === 'select' && is_array($options)) {
                        if (! in_array($value, $options)) {
                            $validator->errors()->add("answers.{$fieldId}", "Pilihan untuk '{$label}' tidak valid.");
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'guest_name.required' => 'Nama lengkap wajib diisi.',
            'guest_email.required' => 'Email wajib diisi.',
            'guest_email.email' => 'Format email tidak valid.',
            'guest_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'guest_wa.regex' => 'Nomor WhatsApp harus berawalan 08 atau 62 (8-13 digit).',
            'commitment_agreed.required' => 'Anda wajib menyetujui komitmen kehadiran.',
            'commitment_agreed.accepted' => 'Anda wajib menyetujui komitmen kehadiran.',
        ];
    }
}
