<?php

namespace App\Http\Requests\PropertyReview;

use App\Enums\RentalStatus;
use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;

class StorePropertyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Rental::where('user_id', $this->user()->id)
            ->where('property_id', $this->property_id)
            ->where('status', RentalStatus::COMPLETED)
            ->exists();
    }

    protected function failedAuthorization(): void
    {
        throw new \Illuminate\Auth\Access\AuthorizationException(
            'Anda belum dapat memberikan ulasan karena belum memiliki riwayat sewa yang telah selesai pada properti ini.'
        );
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Rating bintang wajib dipilih (1-5 bintang).',
            'rating.integer' => 'Rating harus berupa angka 1 hingga 5.',
            'rating.min' => 'Silakan pilih minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'comment.required' => 'Ulasan teks wajib diisi.',
            'comment.min' => 'Ulasan teks minimal 3 karakter.',
        ];
    }
}
