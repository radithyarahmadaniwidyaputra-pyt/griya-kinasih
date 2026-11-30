<?php

namespace App\Http\Requests\PropertyReview;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $hasRented = \App\Models\Rental::where('user_id', $this->user()->id)
            ->where('property_id', $this->property_id)
            ->whereIn('status', [\App\Enums\RentalStatus::ACTIVE, \App\Enums\RentalStatus::COMPLETED])
            ->exists();

        return $hasRented;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
