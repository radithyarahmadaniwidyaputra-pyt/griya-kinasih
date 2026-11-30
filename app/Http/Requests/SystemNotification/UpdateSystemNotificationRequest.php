<?php

namespace App\Http\Requests\SystemNotification;

use App\Enums\NotificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rental_id' => ['sometimes', 'nullable', 'string', 'exists:rentals,id'],
            'user_id' => ['sometimes', 'nullable', 'string', 'exists:users,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'message' => ['sometimes', 'required', 'string'],
            'type' => ['sometimes', 'required', Rule::enum(NotificationType::class)],
            'target_audience' => ['sometimes', 'nullable', 'string', 'in:all,active_tenants,waiting_list,overdue_bills,single'],
            'is_read' => ['sometimes', 'boolean'],
        ];
    }
}
