<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class PrePushCheck extends Command
{
    protected $signature = 'noms:pre-push-check
        {--allow-dirty : Allow dirty working tree for local development checks}
        {--skip-tests : Skip php artisan test}
        {--skip-audits : Skip composer audit and npm audit}
        {--skip-build : Skip npm run build}
        {--skip-command-checks : Skip nested artisan command checks for isolated tests}';

    protected $description = 'Run read-only repository checks before pushing NOMS.';

    /**
     * @var array<int, array{Check: string, Status: string, Detail: string}>
     */
    private array $rows = [];

    public function handle(): int
    {
        $this->git();
        $this->trackedFiles();
        $this->largeFiles();
        $this->localPaths();
        $this->secretPatterns();
        $this->releaseFiles();
        $this->version();
        $this->database();
        if (! $this->option('skip-command-checks')) {
            $this->commands();
        }

        $blocked = collect($this->rows)->where('Status', 'BLOCKED')->count();
        $warnings = collect($this->rows)->where('Status', 'WARNING')->count();

        $this->table(['Check', 'Status', 'Detail'], $this->rows);
        $this->line("Summary: {$blocked} blocked, {$warnings} warnings.");

        return $blocked > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function git(): void
    {
        $branch = trim($this->runProcess(['git', 'branch', '--show-current'])->output);
        $this->record('Branch', str_starts_with($branch, 'release/') ? 'PASS' : 'WARNING', $branch ?: 'unknown');

        $status = trim($this->runProcess(['git', 'status', '--short'])->output);
        $clean = $status === '';
        $this->record('Working tree', $clean || $this->option('allow-dirty') ? ($clean ? 'PASS' : 'WARNING') : 'BLOCKED', $clean ? 'Clean.' : 'Working tree has local changes.');

        $this->record('Diff whitespace', $this->runProcess(['git', 'diff', '--check'])->ok ? 'PASS' : 'BLOCKED', 'git diff --check completed.');
    }

    private function trackedFiles(): void
    {
        $files = $this->tracked();
        $patterns = [
            '/(^|\/)\.env$/',
            '/(^|\/)\.env\.production$/',
            '/(^|\/)\.env\.staging$/',
            '/^node_modules\//',
            '/^vendor\//',
            '/^public\/build\//',
            '/^public\/storage\//',
            '/^storage\/app\/private\/(?!\.gitignore$)/',
            '/^storage\/logs\/(?!\.gitignore$)/',
            '/^database\/.*\.(sqlite|sql)$/',
            '/\.(pdf|xlsx|xls)$/',
        ];

        $bad = collect($files)->filter(fn (string $file) => collect($patterns)->contains(fn (string $pattern) => preg_match($pattern, $file) === 1))->values();
        $this->record('Sensitive tracked files', $bad->isEmpty() ? 'PASS' : 'BLOCKED', $bad->isEmpty() ? 'No sensitive tracked files.' : $bad->count().' risky tracked file(s).');
    }

    private function largeFiles(): void
    {
        $large = collect($this->tracked())
            ->map(fn (string $file) => ['file' => $file, 'size' => is_file(base_path($file)) ? filesize(base_path($file)) : 0])
            ->filter(fn (array $file) => $file['size'] > 10 * 1024 * 1024);

        $this->record('Large tracked files', $large->isEmpty() ? 'PASS' : 'WARNING', $large->isEmpty() ? 'No tracked file over 10 MB.' : $large->count().' tracked file(s) over 10 MB.');
    }

    private function localPaths(): void
    {
        $matches = 0;
        foreach ($this->textFiles() as $file) {
            $content = File::get(base_path($file));
            if (preg_match('/C:\\\\|C:\/|Users\/|OneDrive|mnt\/c\/|home\/|GUSNIK|RIKA|NotarisPPAT-app/', $content)) {
                $matches++;
            }
        }

        $this->record('Local path references', $matches === 0 ? 'PASS' : 'WARNING', $matches === 0 ? 'No local workstation path references.' : $matches.' file(s) contain local path-like text.');
    }

    private function secretPatterns(): void
    {
        $blocked = 0;
        $warnings = 0;

        foreach ($this->textFiles() as $file) {
            if (in_array($file, ['composer.lock', 'package-lock.json'], true)) {
                continue;
            }

            foreach (preg_split('/\R/', File::get(base_path($file))) ?: [] as $line) {
                if (! preg_match('/APP_KEY=|DB_PASSWORD=|MAIL_PASSWORD=|AWS_SECRET|API_KEY|PRIVATE KEY|BEGIN RSA|BEGIN OPENSSH|TOKEN=|password123|admin123/i', $line)) {
                    continue;
                }

                $looksSecret = preg_match('/APP_KEY=base64\S+|DB_PASSWORD=(?!CHANGE_ME$|$)\S+|MAIL_PASSWORD=(?!null$|CHANGE_ME$|$)\S+|BEGIN .*PRIVATE KEY|TOKEN=\S+/i', trim($line)) === 1;

                if (! $looksSecret || $file === 'app/Console/Commands/PrePushCheck.php' || str_contains($line, "env('") || str_contains($line, '_token') || str_contains(strtolower($line), 'csrf') || str_contains($file, 'tests/') || str_contains($file, 'docs/')) {
                    $warnings++;
                } else {
                    $blocked++;
                }
            }
        }

        $status = $blocked > 0 ? 'BLOCKED' : ($warnings > 0 ? 'WARNING' : 'PASS');
        $detail = $blocked > 0 ? $blocked.' possible secret line(s).' : ($warnings > 0 ? $warnings.' placeholder/test pattern(s).' : 'No secret pattern found.');
        $this->record('Secret patterns', $status, $detail);
    }

    private function releaseFiles(): void
    {
        foreach ([
            'docs/RELEASE_MANIFEST_1.0.0-rc.1.md',
            'docs/RELEASE_NOTES_1.0.0-rc.1.md',
            'CHANGELOG.md',
            'docs/STAGING_DEPLOYMENT.md',
            'docs/ROLLBACK_PLAN.md',
            'docs/examples/.env.staging.example',
            '.github/workflows/ci.yml',
            '.github/PULL_REQUEST_TEMPLATE.md',
            '.github/ISSUE_TEMPLATE/bug_report.yml',
            '.github/ISSUE_TEMPLATE/feature_request.yml',
        ] as $file) {
            $this->record('Required file: '.$file, File::exists(base_path($file)) ? 'PASS' : 'BLOCKED', File::exists(base_path($file)) ? 'Exists.' : 'Missing.');
        }
    }

    private function version(): void
    {
        $this->record('Version config', config('noms.version') === '1.0.0-rc.1' ? 'PASS' : 'BLOCKED', 'NOMS version: '.config('noms.version').'.');
    }

    private function database(): void
    {
        try {
            $serviceNull = Schema::hasTable('file_applications') ? DB::table('file_applications')->whereNull('service_code')->count() : null;
            $legacyDeeds = Schema::hasTable('deed_numberings') && Schema::hasColumn('deed_numberings', 'repertorium_period_id')
                ? DB::table('deed_numberings')->whereNull('repertorium_period_id')->count()
                : null;

            $this->record('Legacy service_code NULL', $serviceNull === 25 ? 'PASS' : 'WARNING', 'Current: '.($serviceNull ?? 'unknown').'.');
            $this->record('Legacy repertorium without period', $legacyDeeds === 4 ? 'PASS' : 'WARNING', 'Current: '.($legacyDeeds ?? 'unknown').'.');
            $this->record('PPAT approval', filter_var(env('REPERTORIUM_PPAT_TEMPLATE_APPROVED', false), FILTER_VALIDATE_BOOL) ? 'PASS' : 'WARNING', 'PPAT template not approved is acceptable for RC if final export remains blocked.');
            $this->record('UAT status', 'WARNING', 'Real respondent UAT is not completed yet.');
        } catch (\Throwable) {
            $this->record('Legacy data checks', 'WARNING', 'Database unavailable for legacy checks.');
        }
    }

    private function commands(): void
    {
        $this->record('Migration status', $this->runProcess([PHP_BINARY, 'artisan', 'migrate:status'])->ok ? 'PASS' : 'BLOCKED', 'migrate:status completed.');
        $this->record('Status audit', $this->runProcess([PHP_BINARY, 'artisan', 'noms:audit-status-values'])->ok ? 'PASS' : 'BLOCKED', 'Status audit completed.');
        $this->record('Repertorium audit', $this->runProcess([PHP_BINARY, 'artisan', 'noms:audit-repertorium-data'])->ok ? 'PASS' : 'BLOCKED', 'Repertorium audit completed.');
        $this->record('Production readiness', $this->runProcess([PHP_BINARY, 'artisan', 'noms:check-production-readiness'])->ok ? 'PASS' : 'BLOCKED', 'Readiness completed.');
        $this->record('Health check', $this->runProcess([PHP_BINARY, 'artisan', 'noms:health-check'])->ok ? 'PASS' : 'BLOCKED', 'Health check completed.');

        if (! $this->option('skip-tests')) {
            $test = $this->runProcess([PHP_BINARY, 'artisan', 'test', '--exclude-group=pre-push-command'], 180, [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
                'DB_URL' => '',
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
                'QUEUE_CONNECTION' => 'sync',
                'MAIL_MAILER' => 'array',
            ]);
            $this->record('Laravel tests', $test->ok ? 'PASS' : 'BLOCKED', $test->ok ? 'php artisan test completed.' : $this->shortOutput($test->output));
        }

        if (! $this->option('skip-audits')) {
            $this->record('Composer audit', $this->runProcess(['composer', 'audit'], 120)->ok ? 'PASS' : 'BLOCKED', 'composer audit completed.');
            $this->record('Composer platform reqs', $this->runProcess(['composer', 'check-platform-reqs'], 120)->ok ? 'PASS' : 'BLOCKED', 'composer check-platform-reqs completed.');
            $this->record('NPM audit', $this->runProcess([$this->npm(), 'audit'], 120)->ok ? 'PASS' : 'BLOCKED', 'npm audit completed.');
        }

        if (! $this->option('skip-build')) {
            $this->record('Frontend build', $this->runProcess([$this->npm(), 'run', 'build'], 120)->ok ? 'PASS' : 'BLOCKED', 'npm run build completed.');
        }
    }

    /**
     * @return array<int, string>
     */
    private function tracked(): array
    {
        return collect(explode("\n", trim($this->runProcess(['git', 'ls-files'])->output)))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function textFiles(): array
    {
        return collect($this->tracked())
            ->reject(fn (string $file) => in_array($file, ['composer.lock', 'package-lock.json'], true))
            ->filter(fn (string $file) => preg_match('/\.(php|md|txt|yml|yaml|json|env|example|css|js|xml)$/', $file) === 1 || in_array($file, ['README.md', 'CHANGELOG.md', '.gitignore'], true))
            ->filter(fn (string $file) => is_file(base_path($file)) && filesize(base_path($file)) < 1024 * 1024)
            ->values()
            ->all();
    }

    /**
     * @param array<int, string> $command
     * @return object{ok: bool, output: string}
     */
    private function runProcess(array $command, int $timeout = 60, array $env = []): object
    {
        $process = new Process($command, base_path());
        $process->setTimeout($timeout);
        if ($env !== []) {
            $process->setEnv($env);
        }
        $process->run();

        return (object) ['ok' => $process->isSuccessful(), 'output' => $process->getOutput().$process->getErrorOutput()];
    }

    private function npm(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'npm.cmd' : 'npm';
    }

    private function shortOutput(string $output): string
    {
        $output = trim(preg_replace('/\s+/', ' ', $output) ?? '');

        return $output === '' ? 'Command failed without output.' : substr($output, 0, 180);
    }

    private function record(string $check, string $status, string $detail): void
    {
        $this->rows[] = ['Check' => $check, 'Status' => $status, 'Detail' => $detail];
    }
}
