<?php

namespace App\Http\Requests\Repertorium;

use App\Models\RepertoriumExport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class GenerateRepertoriumExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $period = $this->route('period');
        $isDraft = $this->boolean('draft') || $period?->isOpen();

        return $period !== null
            && Gate::allows('generate', [RepertoriumExport::class, $period, $isDraft]);
    }

    public function rules(): array
    {
        return [
            'draft' => ['nullable', 'boolean'],
        ];
    }
}
