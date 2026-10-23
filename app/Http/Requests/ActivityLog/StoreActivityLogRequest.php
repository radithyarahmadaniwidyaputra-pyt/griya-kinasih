<?php

namespace App\Http\Requests\ActivityLog;

use App\Enums\ActivityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::enum(ActivityType::class)],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:100'],
        ];
    }
}
