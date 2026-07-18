<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AuditEventRepository;
use App\Repositories\MaintenanceAuditLogRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mencatat aktivitas penting sistem ke audit trail.
 */
class AuditTrailService
{
    private const REDACTED = '[REDACTED]';
    private const MAX_STRING_LENGTH = 500;
    private const MAX_METADATA_BYTES = 12000;

    /**
     * @var array<int, string>
     */
    private array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'remember_token',
        'otp',
        'otp_code',
        'secret',
        'api_key',
        'authorization',
        'cookie',
        'session',
        'file',
        'attachment',
        'document_content',
        'captcha_answer',
        'internal_note',
        'content',
        'base64',
    ];

    public function __construct(
        private readonly AuditEventRepository $events,
        private readonly MaintenanceAuditLogRepository $maintenanceLogs,
    ) {
    }

    /**
     * Mencatat event audit dari request aktif.
     *
     * @param array<string, mixed> $metadata
     */
    public function record(
        Request $request,
        string $action,
        string $status = 'success',
        ?string $objectType = null,
        ?string $objectId = null,
        array $metadata = [],
    ): void {
        /** @var User|null $user */
        $user = $request->user();
        $metadata = $this->sanitizeMetadata($metadata);
        $category = $this->categoryFor($action, $objectType);
        $targetId = $this->numericTargetId($objectId);
        $applicationId = $this->numericTargetId($metadata['application_id'] ?? $metadata['file_application_id'] ?? null);
        $actorRole = $user?->normalizedRole() ?? $user?->role;

        try {
            $this->events->create([
                'user_id' => $user?->id,
                'role' => $actorRole,
                'actor_role' => $actorRole,
                'action' => $action,
                'category' => $category,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'target_type' => $objectType,
                'target_id' => $targetId,
                'application_id' => $applicationId,
                'status' => $status,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $metadata,
            ]);

            $this->maintenanceLogs->create([
                'user_id' => $user?->id,
                'role' => $actorRole,
                'action' => $action,
                'module' => $category,
                'status' => $status,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => array_filter([
                    'object_id' => $objectId,
                    'legacy_object_type' => $objectType,
                    ...$metadata,
                ], fn ($value) => $value !== null),
            ]);
        } catch (Throwable $exception) {
            Log::error('Audit trail write failed.', [
                'action' => $action,
                'status' => $status,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function sanitizeMetadata(array $metadata): array
    {
        $sanitized = $this->sanitizeValue($metadata);
        $json = json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        if ($json !== false && strlen($json) > self::MAX_METADATA_BYTES) {
            return [
                'truncated' => true,
                'summary' => 'Metadata terlalu besar dan dipangkas oleh AuditTrailService.',
                'original_bytes' => strlen($json),
            ];
        }

        return is_array($sanitized) ? $sanitized : [];
    }

    private function sanitizeValue(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && $this->isSensitiveKey($key)) {
            return self::REDACTED;
        }

        if (is_array($value)) {
            $sanitized = [];

            foreach ($value as $childKey => $childValue) {
                $sanitized[$childKey] = $this->sanitizeValue($childValue, is_string($childKey) ? $childKey : null);
            }

            return $sanitized;
        }

        if (is_string($value) && strlen($value) > self::MAX_STRING_LENGTH) {
            return substr($value, 0, self::MAX_STRING_LENGTH).'... [TRUNCATED]';
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace(['-', ' '], '_', $key));

        foreach ($this->sensitiveKeys as $sensitiveKey) {
            if ($normalized === $sensitiveKey || str_ends_with($normalized, '_'.$sensitiveKey)) {
                return true;
            }
        }

        return false;
    }

    private function categoryFor(string $action, ?string $objectType): string
    {
        if (str_contains($action, '.')) {
            return str($action)->before('.')->replace('_', '-')->toString();
        }

        return $objectType ?: 'system';
    }

    private function numericTargetId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return null;
    }
}
