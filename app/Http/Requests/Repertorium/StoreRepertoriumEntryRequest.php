<?php

namespace App\Http\Requests\Repertorium;

use App\Enums\RepertoriumType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class StoreRepertoriumEntryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $extraData = $this->input('extra_data', []);

        foreach (['protested_to', 'protester', 'ppat_deed_type'] as $field) {
            if ($this->filled($field)) {
                $extraData[$field] = $this->input($field);
            }
        }

        if ($extraData !== []) {
            $this->merge(['extra_data' => $extraData]);
        }
    }

    public function authorize(): bool
    {
        /** @var RepertoriumPeriod|null $period */
        $period = $this->route('period');

        return $this->user()?->isActive()
            && $this->user()?->hasRole(['staff', 'admin', 'notary'])
            && $period?->isOpen();
    }

    public function rules(): array
    {
        $type = RepertoriumType::normalize($this->repertoriumType());

        $rules = [
            'sequence_number' => ['nullable', 'integer', 'min:1'],
            'monthly_number' => ['nullable', 'string', 'max:80'],
            'deed_number' => ['nullable', 'string', 'max:80'],
            'entry_date' => ['required', 'date'],
            'application_id' => ['nullable', 'integer', 'exists:file_applications,id'],
            'document_title' => ['nullable', 'string', 'max:180'],
            'party_names' => ['nullable', 'array', 'max:12'],
            'party_names.*' => ['nullable', 'string', 'max:180'],
            'party_primary' => ['nullable', 'string', 'max:180'],
            'party_secondary' => ['nullable', 'string', 'max:180'],
            'letter_date' => ['nullable', 'date'],
            'registered_date' => ['nullable', 'date'],
            'instrument_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'object_summary' => ['nullable', 'string', 'max:1000'],
            'transaction_summary' => ['nullable', 'string', 'max:1000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'extra_data' => ['nullable', 'array'],
            'extra_data.*' => ['nullable', 'string', 'max:255'],
        ];

        foreach (RepertoriumType::requiredFields($type) as $field) {
            if ($field === 'deed_number') {
                continue;
            }

            if ($field === 'party_names') {
                $rules['party_names'][0] = 'required';
            } elseif ($field === 'signer_name') {
                $rules['party_primary'][0] = 'required';
            } elseif ($field === 'protested_to' || $field === 'protester' || $field === 'ppat_deed_type') {
                $rules["extra_data.{$field}"][0] = 'required';
            } else {
                $rules[$field][0] = 'required';
            }
        }

        return $rules;
    }

    protected function repertoriumType(): ?string
    {
        return $this->route('period')?->type;
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        foreach (['protested_to', 'protester', 'ppat_deed_type'] as $field) {
            if (Arr::has($data, "extra_data.{$field}")) {
                continue;
            }

            if ($this->filled($field)) {
                $data['extra_data'][$field] = $this->input($field);
            }
        }

        if ($key !== null) {
            return data_get($data, $key, $default);
        }

        return $data;
    }
}
