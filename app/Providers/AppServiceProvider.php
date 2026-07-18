<?php

namespace App\Providers;

use App\Models\User;
use App\Models\DeedNumbering;
use App\Models\RepertoriumExport;
use App\Models\RepertoriumPeriod;
use App\Policies\MaintenancePolicy;
use App\Policies\RepertoriumEntryPolicy;
use App\Policies\RepertoriumExportPolicy;
use App\Policies\RepertoriumPeriodPolicy;
use App\Services\MaintenanceAccessService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(DeedNumbering::class, RepertoriumEntryPolicy::class);
        Gate::policy(RepertoriumExport::class, RepertoriumExportPolicy::class);
        Gate::policy(RepertoriumPeriod::class, RepertoriumPeriodPolicy::class);

        Gate::define('maintenance.access', function (User $user): bool {
            return app(MaintenancePolicy::class)->access($user)
                && app(MaintenanceAccessService::class)->userCanAccess($user);
        });
        Gate::define('maintenance.backup', fn (User $user): bool => app(MaintenancePolicy::class)->backup($user));
        Gate::define('maintenance.restore', fn (User $user): bool => app(MaintenancePolicy::class)->restore($user));
        Gate::define('maintenance.backup.download', fn (User $user): bool => app(MaintenancePolicy::class)->downloadBackup($user));
        Gate::define('maintenance.backup.delete', fn (User $user): bool => app(MaintenancePolicy::class)->deleteBackup($user));
        Gate::define('maintenance.cache.clear', fn (User $user): bool => app(MaintenancePolicy::class)->clearCache($user));
        Gate::define('maintenance.queue.restart', fn (User $user): bool => app(MaintenancePolicy::class)->restartQueue($user));
        Gate::define('maintenance.emergency', fn (User $user): bool => app(MaintenancePolicy::class)->emergency($user));
    }
}
