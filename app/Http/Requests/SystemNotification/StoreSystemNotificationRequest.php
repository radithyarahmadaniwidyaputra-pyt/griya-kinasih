<?php

namespace App\Http\Requests\SystemNotification;

use App\Enums\NotificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSystemNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rental_id' => ['nullable', 'string', 'exists:rentals,id'],
            'user_id' => ['nullable', 'string', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'type' => ['sometimes', 'required', Rule::enum(NotificationType::class)],
            'target_audience' => ['required_without_all:user_id,rental_id', 'nullable', 'string', 'in:all,active_tenants,waiting_list,overdue_bills,single'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul notifikasi wajib diisi.',
            'message.required' => 'Isi pesan notifikasi wajib diisi.',
            'target_audience.required_without_all' => 'Target penerima wajib dipilih.',
        ];
    }
}
