<?php

use App\Http\Controllers\Maintenance\MaintenanceAuthController;
use App\Http\Controllers\Maintenance\MaintenanceBackupController;
use App\Http\Controllers\Maintenance\MaintenanceCacheController;
use App\Http\Controllers\Maintenance\MaintenanceDashboardController;
use App\Http\Controllers\Maintenance\MaintenanceEmergencyController;
use App\Http\Controllers\Maintenance\MaintenanceQueueController;
use App\Http\Controllers\Maintenance\MaintenanceSchedulerController;
use App\Http\Controllers\Maintenance\MaintenanceSecurityController;
use App\Http\Controllers\Maintenance\MaintenanceStorageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/maintenance-center', '/noms/system-center');
Route::redirect('/maintenance-center/verify', '/noms/system-center/verify');
Route::get('/maintenance-center/modules/{module}', fn (string $module) => redirect()->route('maintenance.module', $module));

Route::prefix('noms/system-center')
    ->name('maintenance.')
    ->middleware(['auth', 'can:maintenance.access'])
    ->group(function (): void {
        Route::get('/verify', [MaintenanceAuthController::class, 'challenge'])
            ->name('challenge');

        Route::post('/verify', [MaintenanceAuthController::class, 'reauth'])
            ->middleware('throttle:5,30')
            ->name('verify');

        Route::post('/lock', [MaintenanceAuthController::class, 'lock'])
            ->name('lock');

        Route::middleware(['verified', 'role:notary,super_admin', 'permission:maintenance.access', 'maintenance.access'])->group(function (): void {
            Route::get('/', [MaintenanceDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/modules/{module}', [MaintenanceDashboardController::class, 'module'])
                ->name('module');

            Route::post('/modules/{module}/actions', [MaintenanceDashboardController::class, 'action'])
                ->middleware('maintenance.rate:10,60')
                ->name('action');

            Route::post('/backup/database', [MaintenanceBackupController::class, 'database'])
                ->middleware(['can:maintenance.backup', 'maintenance.rate:4,300'])
                ->name('backup.database');
            Route::post('/backup/uploads', [MaintenanceBackupController::class, 'uploads'])
                ->middleware(['can:maintenance.backup', 'maintenance.rate:4,300'])
                ->name('backup.uploads');
            Route::post('/backup/full', [MaintenanceBackupController::class, 'full'])
                ->middleware(['can:maintenance.backup', 'maintenance.rate:3,600'])
                ->name('backup.full');
            Route::get('/backups/{backup}/download', [MaintenanceBackupController::class, 'download'])
                ->middleware(['can:maintenance.backup.download', 'maintenance.rate:6,300'])
                ->name('backup.download');
            Route::post('/backups/{backup}/verify', [MaintenanceBackupController::class, 'verify'])
                ->middleware('maintenance.rate:8,300')
                ->name('backup.verify');
            Route::delete('/backups/{backup}', [MaintenanceBackupController::class, 'delete'])
                ->middleware(['can:maintenance.backup.delete', 'maintenance.rate:4,300'])
                ->name('backup.delete');

            Route::post('/storage/scan', [MaintenanceStorageController::class, 'scan'])
                ->middleware('maintenance.rate:6,300')
                ->name('storage.scan');
            Route::post('/storage/clean-preview', [MaintenanceStorageController::class, 'cleanPreview'])
                ->middleware('maintenance.rate:6,300')
                ->name('storage.clean-preview');

            Route::post('/cache/clear', [MaintenanceCacheController::class, 'clear'])
                ->middleware(['can:maintenance.cache.clear', 'maintenance.rate:8,300'])
                ->name('cache.clear');
            Route::post('/cache/optimize', [MaintenanceCacheController::class, 'optimize'])
                ->middleware(['can:maintenance.cache.clear', 'maintenance.rate:5,300'])
                ->name('cache.optimize');
            Route::get('/queue/status', [MaintenanceQueueController::class, 'status'])
                ->name('queue.status');
            Route::post('/queue/restart', [MaintenanceQueueController::class, 'restart'])
                ->middleware(['can:maintenance.queue.restart', 'maintenance.rate:6,300'])
                ->name('queue.restart');
            Route::get('/scheduler/status', [MaintenanceSchedulerController::class, 'status'])
                ->name('scheduler.status');
            Route::post('/scheduler/run', [MaintenanceSchedulerController::class, 'run'])
                ->middleware('maintenance.rate:3,300')
                ->name('scheduler.run');
            Route::get('/security/summary', [MaintenanceSecurityController::class, 'summary'])
                ->name('security.summary');
            Route::get('/emergency/status', [MaintenanceEmergencyController::class, 'status'])
                ->name('emergency.status');
            Route::post('/emergency/enable', [MaintenanceEmergencyController::class, 'enable'])
                ->middleware(['can:maintenance.emergency', 'maintenance.rate:3,600'])
                ->name('emergency.enable');
            Route::post('/emergency/disable', [MaintenanceEmergencyController::class, 'disable'])
                ->middleware(['can:maintenance.emergency', 'maintenance.rate:3,600'])
                ->name('emergency.disable');
        });
    });
