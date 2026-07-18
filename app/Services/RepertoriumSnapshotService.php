<?php

namespace App\Services;

use App\Models\FileApplication;

class RepertoriumSnapshotService
{
    public function fromApplication(?FileApplication $application): array
    {
        if (! $application) {
            return [];
        }

        $application->loadMissing('applicationParties');

        return array_filter([
            'application_id' => $application->id,
            'file_number' => $application->file_number,
            'tracking_code' => $application->tracking_code,
            'service_code' => $application->service_code,
            'party_names' => $application->applicationParties
                ->pluck('name')
                ->filter()
                ->take(12)
                ->values()
                ->all(),
            'transaction_summary' => $this->safeTransactionSummary($application->transaction_data ?? []),
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    }

    public function compactMetadata(array $metadata): array
    {
        return collect($metadata)
            ->reject(fn ($value, $key) => in_array($key, [
                'password',
                'token',
                'file_path',
                'internal_note',
                'document_content',
                'nik',
                'spouse_nik',
            ], true))
            ->map(fn ($value) => is_string($value) ? str($value)->limit(500)->toString() : $value)
            ->all();
    }

    private function safeTransactionSummary(array $data): ?string
    {
        $parts = collect([
            $data['document_title'] ?? null,
            $data['land_address'] ?? null,
            $data['object_address'] ?? null,
            $data['company_name'] ?? null,
            $data['business_type'] ?? null,
        ])->filter()->map(fn ($value) => str((string) $value)->limit(120)->toString());

        return $parts->isEmpty() ? null : $parts->implode(' | ');
    }
}
