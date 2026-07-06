<?php

namespace App\Http\Requests\Maintenance;

class EmergencyModeRequest extends ConfirmMaintenanceActionRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
