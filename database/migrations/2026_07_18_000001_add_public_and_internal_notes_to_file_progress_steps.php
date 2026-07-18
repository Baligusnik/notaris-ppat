<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('file_progress_steps')) {
            return;
        }

        Schema::table('file_progress_steps', function (Blueprint $table): void {
            if (! Schema::hasColumn('file_progress_steps', 'public_note')) {
                $table->text('public_note')->nullable()->after('admin_note');
            }

            if (! Schema::hasColumn('file_progress_steps', 'internal_note')) {
                $table->text('internal_note')->nullable()->after('public_note');
            }
        });

        DB::table('file_progress_steps')
            ->whereNull('internal_note')
            ->whereNotNull('admin_note')
            ->orderBy('id')
            ->chunkById(500, function ($steps): void {
                foreach ($steps as $step) {
                    DB::table('file_progress_steps')
                        ->where('id', $step->id)
                        ->whereNull('internal_note')
                        ->update(['internal_note' => $step->admin_note]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('file_progress_steps')) {
            return;
        }

        Schema::table('file_progress_steps', function (Blueprint $table): void {
            if (Schema::hasColumn('file_progress_steps', 'internal_note')) {
                $table->dropColumn('internal_note');
            }

            if (Schema::hasColumn('file_progress_steps', 'public_note')) {
                $table->dropColumn('public_note');
            }
        });
    }
};
