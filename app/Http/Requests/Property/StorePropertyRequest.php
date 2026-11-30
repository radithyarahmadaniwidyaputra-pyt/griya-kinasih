<?php
namespace App\Http\Requests\Property;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::enum(PropertyType::class)],
            'price' => ['required', 'numeric', 'min:0'],
            'address' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', Rule::enum(PropertyStatus::class)],
            'unit' => ['sometimes', 'integer', 'min:0'],
            'occupied_unit' => ['sometimes', 'integer', 'min:0'],
            'duration' => ['sometimes', 'string', Rule::enum(PropertyDuration::class)],
            'facilities' => ['sometimes', 'array'],
            'facilities.*' => ['string', 'exists:facilities,id'],
            'images' => ['sometimes', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
