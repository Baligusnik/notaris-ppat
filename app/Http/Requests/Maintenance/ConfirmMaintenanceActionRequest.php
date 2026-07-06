<?php

namespace App\Http\Requests\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmMaintenanceActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('maintenance.access') === true;
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'accepted'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
