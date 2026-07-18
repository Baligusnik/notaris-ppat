<?php

namespace App\Http\Requests\Repertorium;

use App\Enums\RepertoriumType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRepertoriumPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && $this->user()?->hasRole('notary');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(RepertoriumType::options()))],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }
}
