<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_events')) {
            return;
        }

        Schema::table('audit_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_events', 'category')) {
                $table->string('category')->nullable()->after('action')->index();
            }

            if (! Schema::hasColumn('audit_events', 'actor_role')) {
                $table->string('actor_role')->nullable()->after('role')->index();
            }

            if (! Schema::hasColumn('audit_events', 'target_type')) {
                $table->string('target_type')->nullable()->after('object_id')->index();
            }

            if (! Schema::hasColumn('audit_events', 'target_id')) {
                $table->unsignedBigInteger('target_id')->nullable()->after('target_type')->index();
            }

            if (! Schema::hasColumn('audit_events', 'application_id')) {
                $table->unsignedBigInteger('application_id')->nullable()->after('target_id')->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('audit_events')) {
            return;
        }

        Schema::table('audit_events', function (Blueprint $table): void {
            foreach ([
                'application_id',
                'target_id',
                'target_type',
                'actor_role',
                'category',
            ] as $column) {
                if (Schema::hasColumn('audit_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
