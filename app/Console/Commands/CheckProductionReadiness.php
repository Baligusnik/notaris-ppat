<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CheckProductionReadiness extends Command
{
    protected $signature = 'noms:check-production-readiness';

    protected $description = 'Run read-only production readiness checks for NOMS.';

    /**
     * @var array<int, array{Check: string, Status: string, Detail: string}>
     */
    private array $rows = [];

    public function handle(): int
    {
        $this->info('NOMS production readiness check');

        $this->checkEnvironment();
        $this->checkStorage();
        $this->checkDatabase();
        $this->checkDependencies();
        $this->checkFrontendBuild();
        $this->checkOperationalFlags();

        $blocked = collect($this->rows)->where('Status', 'BLOCKED')->count();
        $warnings = collect($this->rows)->where('Status', 'WARNING')->count();

        $this->table(['Check', 'Status', 'Detail'], $this->rows);
        $this->line("Summary: {$blocked} blocked, {$warnings} warnings.");

        return $blocked > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function checkEnvironment(): void
    {
        $this->record('APP_KEY', config('app.key') ? 'PASS' : 'BLOCKED', config('app.key') ? 'Application key is configured.' : 'APP_KEY is empty.');
        $this->record('APP_ENV', app()->environment('production') ? 'PASS' : 'WARNING', 'Current environment: '.app()->environment().'.');
        $this->record('APP_DEBUG', config('app.debug') ? 'WARNING' : 'PASS', config('app.debug') ? 'Disable APP_DEBUG in production.' : 'Debug mode is disabled.');
        $this->record('APP_URL', str_starts_with((string) config('app.url'), 'https://') ? 'PASS' : 'WARNING', 'Current URL: '.config('app.url').'.');

        $this->record('SESSION_DRIVER', config('session.driver') === 'database' ? 'PASS' : 'WARNING', 'Current driver: '.config('session.driver').'.');
        $this->record('SESSION_SECURE_COOKIE', config('session.secure') ? 'PASS' : 'WARNING', config('session.secure') ? 'Secure cookie enabled.' : 'Enable on HTTPS production.');
        $this->record('SESSION_HTTP_ONLY', config('session.http_only') ? 'PASS' : 'BLOCKED', config('session.http_only') ? 'HTTP only cookie enabled.' : 'Session cookie must be HTTP only.');
        $this->record('SESSION_SAME_SITE', in_array(config('session.same_site'), ['lax', 'strict'], true) ? 'PASS' : 'WARNING', 'Current SameSite: '.(config('session.same_site') ?: 'none').'.');
    }

    private function checkStorage(): void
    {
        foreach ([storage_path(), base_path('bootstrap/cache')] as $path) {
            $this->record('Writable path: '.$path, is_writable($path) ? 'PASS' : 'BLOCKED', is_writable($path) ? 'Writable.' : 'Not writable.');
        }

        $privateRoot = storage_path('app/private');
        $this->record('Private storage', is_dir($privateRoot) && is_writable($privateRoot) ? 'PASS' : 'BLOCKED', is_dir($privateRoot) ? 'Private storage exists.' : 'Private storage directory is missing.');

        $publicLink = public_path('storage');
        $this->record('Public storage link', is_link($publicLink) || is_dir($publicLink) ? 'PASS' : 'WARNING', is_link($publicLink) || is_dir($publicLink) ? 'Public storage link/path exists.' : 'Run storage:link only if public assets are required.');

        $backupDisk = (string) config('maintenance.backup_disk', 'local');
        $backupPath = (string) config('maintenance.backup_path', 'private/backups');
        try {
            $fullPath = Storage::disk($backupDisk)->path($backupPath);
            $parent = dirname($fullPath);
            $this->record('Backup path parent', is_dir($parent) && is_writable($parent) ? 'PASS' : 'WARNING', "Disk {$backupDisk}, path {$backupPath}.");
        } catch (Throwable $exception) {
            $this->record('Backup path parent', 'WARNING', 'Cannot resolve backup path: '.$exception->getMessage());
        }
    }

    private function checkDatabase(): void
    {
        try {
            DB::connection()->getPdo();
            $this->record('Database connection', 'PASS', 'Connection is available.');
        } catch (Throwable $exception) {
            $this->record('Database connection', 'BLOCKED', 'Cannot connect to database.');

            return;
        }

        try {
            if (! Schema::hasTable('migrations')) {
                $this->record('Migrations table', 'BLOCKED', 'Table migrations is missing.');

                return;
            }

            $ran = DB::table('migrations')->pluck('migration')->all();
            $files = collect(File::files(database_path('migrations')))
                ->map(fn ($file) => pathinfo($file->getFilename(), PATHINFO_FILENAME))
                ->values()
                ->all();
            $pending = array_values(array_diff($files, $ran));

            $this->record('Migrations', count($pending) === 0 ? 'PASS' : 'BLOCKED', count($pending) === 0 ? count($ran).' migrations ran.' : count($pending).' migration(s) pending.');
        } catch (Throwable $exception) {
            $this->record('Migrations', 'BLOCKED', 'Cannot read migration status.');
        }
    }

    private function checkDependencies(): void
    {
        $composer = $this->readJson(base_path('composer.lock'));
        $packages = collect($composer['packages'] ?? [])->keyBy('name');
        $guzzle = ltrim((string) data_get($packages, 'guzzlehttp/guzzle.version', '0'), 'v');
        $psr7 = ltrim((string) data_get($packages, 'guzzlehttp/psr7.version', '0'), 'v');

        $this->record('guzzlehttp/guzzle', version_compare($guzzle, '7.12.1', '>=') ? 'PASS' : 'BLOCKED', 'Installed: '.$guzzle.', required: >= 7.12.1.');
        $this->record('guzzlehttp/psr7', version_compare($psr7, '2.12.1', '>=') ? 'PASS' : 'BLOCKED', 'Installed: '.$psr7.', required: >= 2.12.1.');

        $this->record('package-lock.json', File::exists(base_path('package-lock.json')) ? 'PASS' : 'BLOCKED', File::exists(base_path('package-lock.json')) ? 'NPM lockfile exists.' : 'NPM lockfile is missing.');
    }

    private function checkFrontendBuild(): void
    {
        $manifest = public_path('build/manifest.json');
        $this->record('Vite manifest', File::exists($manifest) ? 'PASS' : 'BLOCKED', File::exists($manifest) ? 'public/build/manifest.json exists.' : 'Run npm run build before deployment.');
    }

    private function checkOperationalFlags(): void
    {
        $this->record('PPAT template approval', filter_var(env('REPERTORIUM_PPAT_TEMPLATE_APPROVED', false), FILTER_VALIDATE_BOOL) ? 'PASS' : 'WARNING', 'PPAT template needs manual legal approval before production use.');
        $this->record('Maintenance password', config('maintenance.password_hash') ? 'PASS' : 'WARNING', config('maintenance.password_hash') ? 'Maintenance password hash is configured.' : 'Set MAINTENANCE_PASSWORD_HASH before production.');
        $this->record('PDF export limit', config('noms.pdf_export_max_entries') > 0 ? 'PASS' : 'WARNING', 'Limit: '.config('noms.pdf_export_max_entries').' entries.');
        $this->record('XLSX export limit', config('noms.xlsx_export_max_entries') > 0 ? 'PASS' : 'WARNING', 'Limit: '.config('noms.xlsx_export_max_entries').' entries.');
    }

    private function record(string $check, string $status, string $detail): void
    {
        $this->rows[] = ['Check' => $check, 'Status' => $status, 'Detail' => $detail];
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        if (! File::exists($path)) {
            return [];
        }

        return json_decode((string) File::get($path), true) ?: [];
    }
}
