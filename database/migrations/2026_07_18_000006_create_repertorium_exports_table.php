<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('repertorium_exports')) {
            Schema::create('repertorium_exports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('repertorium_period_id')->nullable()->constrained('repertorium_periods')->nullOnDelete();
                $table->string('report_type', 40)->default('period')->index();
                $table->string('type', 40)->nullable()->index();
                $table->unsignedSmallInteger('year')->nullable()->index();
                $table->unsignedTinyInteger('month')->nullable()->index();
                $table->string('format', 16)->index();
                $table->string('export_status', 24)->default('generated')->index();
                $table->boolean('is_draft')->default(false)->index();
                $table->string('file_path');
                $table->string('file_name');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('sha256', 64);
                $table->unsignedInteger('entry_count')->default(0);
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('generated_at')->nullable();
                $table->string('template_version', 80);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['report_type', 'year', 'month'], 'repertorium_exports_report_period_idx');
                $table->index(['repertorium_period_id', 'format'], 'repertorium_exports_period_format_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('repertorium_exports');
    }
};
