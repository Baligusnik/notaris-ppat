<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->json('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('operational_report_exports')) {
            Schema::create('operational_report_exports', function (Blueprint $table): void {
                $table->id();
                $table->string('report_type', 40)->index();
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->nullable()->index();
                $table->string('format', 16)->index();
                $table->string('export_status', 24)->default('generated')->index();
                $table->string('file_path');
                $table->string('file_name');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('sha256', 64);
                $table->unsignedInteger('row_count')->default(0);
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('generated_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['report_type', 'year', 'month'], 'operational_exports_report_period_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_report_exports');
        Schema::dropIfExists('notifications');
    }
};
