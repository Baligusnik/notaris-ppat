<?php

namespace Tests\Feature;

use Database\Seeders\DefaultUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class RepositoryReleasePackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_repository_files_are_present(): void
    {
        foreach ([
            'docs/examples/.env.staging.example',
            'scripts/deploy-staging.sh',
            'docs/ROLLBACK_PLAN.md',
            'docs/RELEASE_MANIFEST_1.0.0-rc.1.md',
            'CHANGELOG.md',
            '.github/PULL_REQUEST_TEMPLATE.md',
            '.github/ISSUE_TEMPLATE/bug_report.yml',
            '.github/ISSUE_TEMPLATE/feature_request.yml',
            '.github/workflows/ci.yml',
        ] as $path) {
            $this->assertFileExists(base_path($path));
        }
    }

    public function test_health_check_runs_without_blocked_status_on_test_database(): void
    {
        $this->artisan('noms:health-check')
            ->assertSuccessful();
    }

    #[Group('pre-push-command')]
    public function test_pre_push_check_can_run_read_only_lightweight_checks(): void
    {
        $this->artisan('noms:pre-push-check', [
            '--allow-dirty' => true,
            '--skip-tests' => true,
            '--skip-audits' => true,
            '--skip-build' => true,
            '--skip-command-checks' => true,
        ])->assertSuccessful();
    }

    public function test_default_user_seeder_requires_explicit_password_outside_local_testing(): void
    {
        App::shouldReceive('environment')
            ->with('production')
            ->andReturn(false);

        App::shouldReceive('environment')
            ->with(['local', 'testing'])
            ->andReturn(false);

        $this->expectException(\RuntimeException::class);

        (new DefaultUserSeeder())->run();
    }
}
