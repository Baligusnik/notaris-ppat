<?php

namespace App\Http\Requests\Maintenance;

class CreateBackupRequest extends ConfirmMaintenanceActionRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'type' => ['required', 'in:database,uploads,full'],
            'label' => ['nullable', 'string', 'max:120'],
        ];
    }
}
