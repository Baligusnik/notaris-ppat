<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'captcha_answer' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Tautan reset password tidak valid.',
            'password.required' => 'Isi password baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'captcha_answer.required' => 'Isi captcha keamanan.',
        ];
    }
}
