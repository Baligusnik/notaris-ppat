<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_backups', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->index();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('filename');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum')->nullable();
            $table->string('status')->default('created')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_storage_scans', function (Blueprint $table): void {
            $table->id();
            $table->string('scope')->default('local')->index();
            $table->unsignedInteger('files_count')->default(0);
            $table->unsignedBigInteger('total_size')->default(0);
            $table->unsignedInteger('suspicious_count')->default(0);
            $table->json('findings')->nullable();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_emergency_states', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false)->index();
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_emergency_states');
        Schema::dropIfExists('maintenance_storage_scans');
        Schema::dropIfExists('maintenance_backups');
    }
};
