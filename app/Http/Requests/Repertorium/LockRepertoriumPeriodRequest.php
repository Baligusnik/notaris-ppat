<?php

namespace App\Http\Requests\Repertorium;

use Illuminate\Foundation\Http\FormRequest;

class LockRepertoriumPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && $this->user()?->hasRole('notary');
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
