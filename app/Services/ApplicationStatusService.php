<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\FileApplication;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ApplicationStatusService
{
    /**
     * @var array<string, array<int, string>>
     */
    private array $allowedTransitions = [
        'draft' => ['submitted', 'cancelled'],
        'submitted' => ['in_process', 'waiting_client', 'completed', 'rejected', 'cancelled'],
        'in_process' => ['waiting_client', 'completed', 'cancelled', 'rejected'],
        'waiting_client' => ['in_process', 'cancelled', 'rejected'],
        'completed' => [],
        'cancelled' => [],
        'rejected' => [],
    ];

    public function normalize(?string $status): ?string
    {
        return ApplicationStatus::normalize($status);
    }

    public function canTransition(?string $from, string $to, ?User $actor = null, bool $override = false): bool
    {
        $from = ApplicationStatus::normalize($from) ?? ApplicationStatus::Submitted->value;
        $to = ApplicationStatus::normalize($to) ?? $to;

        if ($from === $to) {
            return true;
        }

        $actorRole = $actor?->normalizedRole() ?? $actor?->role;

        if ($override && $actor && in_array($actorRole, ['notary'], true)) {
            return true;
        }

        return in_array($to, $this->allowedTransitions[$from] ?? [], true);
    }

    public function transition(
        FileApplication $application,
        string $to,
        ?User $actor = null,
        bool $override = false,
        ?string $reason = null,
    ): void {
        $to = ApplicationStatus::normalize($to) ?? $to;

        if (! $this->canTransition($application->status, $to, $actor, $override)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status {$application->status} ke {$to} tidak diizinkan.",
            ]);
        }

        if ($override && blank($reason)) {
            throw ValidationException::withMessages([
                'status_reason' => 'Override status wajib memiliki alasan.',
            ]);
        }

        $application->update([
            'status' => $to,
            'completed_at' => $to === ApplicationStatus::Completed->value ? now() : $application->completed_at,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function allowedTransitions(): array
    {
        return $this->allowedTransitions;
    }
}
