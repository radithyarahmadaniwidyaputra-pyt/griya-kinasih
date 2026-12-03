<?php

namespace App\Http\Requests\PropertyReview;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->property_review->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'rating' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
