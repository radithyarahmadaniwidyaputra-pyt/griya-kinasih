<?php

namespace App\Http\Requests\Rental;

use Illuminate\Foundation\Http\FormRequest;

class TerminateRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === \App\Enums\Role::ADMIN;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'inspect_unit' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penghentian sewaan wajib diisi.',
            'reason.min' => 'Alasan penghentian sewaan minimal 5 karakter.',
        ];
    }
}
