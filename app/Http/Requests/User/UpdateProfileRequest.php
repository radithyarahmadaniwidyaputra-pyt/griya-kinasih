<?php

namespace App\Http\Requests\User;

use App\Services\WhatsAppService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'phone_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && trim((string) $value) !== '') {
                        if (!WhatsAppService::normalizeIndonesianPhone((string) $value)) {
                            $fail('Format nomor WhatsApp tidak valid. Gunakan 08 diikuti 8-11 digit.');
                        }
                    }
                },
            ],
        ];
    }
}
