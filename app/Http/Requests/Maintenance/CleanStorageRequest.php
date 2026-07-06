<?php

namespace App\Http\Requests\Maintenance;

class CleanStorageRequest extends ConfirmMaintenanceActionRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'items' => ['nullable', 'array'],
            'items.*' => ['string', 'max:500'],
        ];
    }
}
