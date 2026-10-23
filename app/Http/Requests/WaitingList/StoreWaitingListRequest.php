<?php

namespace App\Http\Requests\WaitingList;

use Illuminate\Foundation\Http\FormRequest;

class StoreWaitingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
        ];
    }
}
