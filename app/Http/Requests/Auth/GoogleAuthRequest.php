<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class GoogleAuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required_without:access_token', 'nullable', 'string'],
            'access_token' => ['required_without:token', 'nullable', 'string'],
        ];
    }
}
