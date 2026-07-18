<?php

namespace App\Http\Requests\Repertorium;

use Illuminate\Foundation\Http\FormRequest;

class VoidRepertoriumEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && $this->user()?->hasRole('notary');
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
