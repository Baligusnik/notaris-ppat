<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Isi email atau username akun.',
        ];
    }
}
