<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role')->nullable()->index();
            $table->string('action')->index();
            $table->string('module')->index();
            $table->string('status')->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('system_backups', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->enum('type', ['database', 'uploads', 'full'])->index();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('disk')->default('local');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('sha256_hash')->nullable();
            $table->boolean('encrypted')->default(false);
            $table->enum('status', ['pending', 'processing', 'success', 'failed'])->default('pending')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('system_health_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('database_status')->index();
            $table->string('storage_status')->index();
            $table->string('queue_status')->index();
            $table->string('scheduler_status')->index();
            $table->string('app_env')->nullable();
            $table->boolean('app_debug')->default(false);
            $table->string('php_version')->nullable();
            $table->string('laravel_version')->nullable();
            $table->json('disk_usage')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('emergency_locks', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false)->index();
            $table->foreignId('enabled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disabled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_locks');
        Schema::dropIfExists('system_health_snapshots');
        Schema::dropIfExists('system_backups');
        Schema::dropIfExists('maintenance_audit_logs');
    }
};
