<?php

namespace App\Http\Requests\WaitingList;

use App\Enums\WaitingListStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWaitingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(WaitingListStatus::class)],
            'offered_at' => ['sometimes', 'nullable', 'date'],
            'confirmation_deadline_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:offered_at'],
        ];
    }
}
