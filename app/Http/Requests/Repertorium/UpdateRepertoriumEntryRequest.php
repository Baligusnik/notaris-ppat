<?php

namespace App\Http\Requests\Repertorium;

use App\Models\DeedNumbering;

class UpdateRepertoriumEntryRequest extends StoreRepertoriumEntryRequest
{
    public function authorize(): bool
    {
        /** @var DeedNumbering|null $entry */
        $entry = $this->route('entry');

        return $this->user()?->isActive()
            && $this->user()?->hasRole(['staff', 'admin', 'notary'])
            && $entry?->period?->isOpen()
            && $entry?->status === 'active';
    }

    protected function repertoriumType(): ?string
    {
        /** @var DeedNumbering|null $entry */
        $entry = $this->route('entry');

        return $entry?->period?->type ?? $entry?->type;
    }
}
