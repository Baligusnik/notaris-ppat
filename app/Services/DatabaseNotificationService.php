<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseNotificationService
{
    /**
     * @param array<string, mixed> $meta
     */
    public function notify(User $user, string $type, string $title, string $body, ?string $url = null, array $meta = []): string
    {
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => $type,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => $this->clean($title),
                'body' => $this->clean($body),
                'url' => $this->safeUrl($url),
                'meta' => $this->safeMeta($meta),
            ], JSON_UNESCAPED_UNICODE),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param iterable<int, User> $users
     * @param array<string, mixed> $meta
     */
    public function notifyMany(iterable $users, string $type, string $title, string $body, ?string $url = null, array $meta = []): void
    {
        foreach ($users as $user) {
            $this->notify($user, $type, $title, $body, $url, $meta);
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function internalRecipients(bool $includeNotary = true): Collection
    {
        return User::query()
            ->whereIn('role', $includeNotary ? ['admin', 'staff', 'notary'] : ['admin', 'staff'])
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('approval_status')
                    ->orWhere('approval_status', 'approved');
            })
            ->get();
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function safeMeta(array $meta): array
    {
        $blocked = [
            'password',
            'token',
            'session',
            'internal_note',
            'admin_note',
            'file_path',
            'path',
            'nik',
            'spouse_nik',
            'power_of_attorney_nik',
        ];

        return collect($meta)
            ->reject(fn ($value, $key) => in_array(strtolower((string) $key), $blocked, true))
            ->map(fn ($value) => is_scalar($value) || $value === null ? $value : '[data]')
            ->all();
    }

    private function safeUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, '/') || str_starts_with($url, url('/')) ? $url : null;
    }

    private function clean(string $value): string
    {
        return str($value)->stripTags()->limit(240, '...')->toString();
    }
}
