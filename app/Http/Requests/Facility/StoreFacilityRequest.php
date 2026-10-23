<?php
namespace App\Http\Requests\Facility;
use Illuminate\Foundation\Http\FormRequest;
class StoreFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:facilities,name'],
        ];
    }
}
