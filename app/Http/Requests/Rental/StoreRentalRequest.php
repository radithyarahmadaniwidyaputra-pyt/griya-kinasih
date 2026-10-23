<?php

namespace App\Http\Requests\Rental;

use Illuminate\Foundation\Http\FormRequest;

class StoreRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }
}
