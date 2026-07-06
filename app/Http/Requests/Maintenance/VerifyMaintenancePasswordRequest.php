<?php

namespace App\Http\Requests\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Memvalidasi password re-authentication Maintenance Center.
 */
class VerifyMaintenancePasswordRequest extends FormRequest
{
    /**
     * Mengizinkan user yang sudah login mengirim password maintenance.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('maintenance.access') === true;
    }

    /**
     * Aturan validasi password maintenance.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'maintenance_password' => ['required', 'string', 'max:255'],
        ];
    }
}
