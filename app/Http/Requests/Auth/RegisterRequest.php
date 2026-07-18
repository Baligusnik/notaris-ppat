<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40', 'required_unless:role,staff'],
            'position' => ['nullable', 'string', 'max:120', 'required_if:role,staff'],
            'role' => [
                'required',
                Rule::in(['user', 'client', 'staff', 'notary', 'notaris']),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (in_array($value, ['notary', 'notaris'], true) && User::query()->whereIn('role', ['notary', 'notaris'])->exists()) {
                        $fail('Akun Notaris utama sudah tersedia. Pendaftaran Notaris tidak dapat dilakukan lagi.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'otp_code' => ['nullable', 'digits:6', 'required_unless:role,staff'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tolong masukkan nama lengkap.',
            'email.required' => 'Tolong masukkan email.',
            'email.email' => 'Format email belum valid.',
            'email.unique' => 'Email sudah digunakan.',
            'phone.required_unless' => 'Tolong masukkan nomor WhatsApp.',
            'position.required_if' => 'Tolong masukkan jabatan/posisi staff.',
            'role.required' => 'Tolong pilih jenis akun.',
            'role.in' => 'Jenis akun tidak tersedia untuk pendaftaran publik.',
            'password.required' => 'Tolong masukkan password.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password belum sama.',
            'otp_code.required_unless' => 'Tolong isi kode OTP WhatsApp.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ];
    }
}
