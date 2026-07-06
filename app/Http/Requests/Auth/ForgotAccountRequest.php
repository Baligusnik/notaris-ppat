<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required_without:email', 'nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required_without' => 'Isi nomor WhatsApp atau email alternatif.',
            'email.email' => 'Format email belum valid.',
        ];
    }
}
