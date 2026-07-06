<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Memvalidasi request login user.
 */
class LoginRequest extends FormRequest
{
    /**
     * Mengizinkan semua guest mengirim request login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi login.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'captcha_answer' => ['required', 'integer'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Tolong masukkan email atau username.',
            'email.email' => 'Tolong masukkan email atau username.',
            'password.required' => 'Tolong masukkan password.',
            'captcha_answer.required' => 'Tolong isi captcha keamanan.',
            'captcha_answer.integer' => 'Captcha yang Anda masukkan salah.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = $validator->errors()->first('email')
            ?: $validator->errors()->first('password')
            ?: $validator->errors()->first('captcha_answer')
            ?: 'Email/username atau password salah.';

        throw new HttpResponseException(
            back()
                ->withErrors($validator)
                ->withInput($this->only('email'))
                ->with('login_failed', $message)
        );
    }
}
