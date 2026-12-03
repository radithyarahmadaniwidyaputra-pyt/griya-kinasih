<?php
namespace App\Http\Requests\Facility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('facilities', 'name')->ignore($this->route('facility')),
            ],
        ];
    }
}
