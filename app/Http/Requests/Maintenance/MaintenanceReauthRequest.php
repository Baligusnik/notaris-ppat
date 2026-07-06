<?php

namespace App\Http\Requests\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

class MaintenanceReauthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('maintenance.access') === true;
    }

    public function rules(): array
    {
        return [
            'maintenance_password' => ['required', 'string', 'max:255'],
        ];
    }

    public function password(): string
    {
        return (string) $this->validated('maintenance_password');
    }
}
