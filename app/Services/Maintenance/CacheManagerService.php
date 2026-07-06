<?php

namespace App\Services\Maintenance;

use Illuminate\Support\Facades\Artisan;

class CacheManagerService
{
    private const ALLOWED_COMMANDS = [
        'cache:clear',
        'config:clear',
        'route:clear',
        'view:clear',
        'config:cache',
        'route:cache',
        'view:cache',
        'optimize:clear',
        'queue:restart',
        'schedule:run',
    ];

    public function clearApplicationCache(): array
    {
        return $this->runCommandSafely('cache:clear');
    }

    public function clearConfigCache(): array
    {
        return $this->runCommandSafely('config:clear');
    }

    public function clearRouteCache(): array
    {
        return $this->runCommandSafely('route:clear');
    }

    public function clearViewCache(): array
    {
        return $this->runCommandSafely('view:clear');
    }

    public function optimize(): array
    {
        return [
            $this->runCommandSafely('config:cache'),
            $this->runCommandSafely('route:cache'),
            $this->runCommandSafely('view:cache'),
        ];
    }

    public function runCommandSafely(string $command): array
    {
        if (! in_array($command, self::ALLOWED_COMMANDS, true)) {
            throw new \InvalidArgumentException('Command maintenance tidak diizinkan.');
        }

        Artisan::call($command);

        return [
            'command' => $command,
            'output' => str($this->sanitizeOutput(Artisan::output()))->limit(500)->toString(),
        ];
    }

    private function sanitizeOutput(string $output): string
    {
        return preg_replace('/(password|secret|token|key)=([^\\s]+)/i', '$1=[hidden]', $output) ?? '';
    }
}
