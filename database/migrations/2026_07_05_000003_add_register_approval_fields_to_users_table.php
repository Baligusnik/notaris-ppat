<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah field approval register tanpa menghapus data user lama.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'approval_status')) {
                    $table->string('approval_status', 30)->nullable()->default('pending')->after('status')->index();
                }

                if (! Schema::hasColumn('users', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn('users', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }

                if (! Schema::hasColumn('users', 'rejected_by')) {
                    $table->foreignId('rejected_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn('users', 'rejected_at')) {
                    $table->timestamp('rejected_at')->nullable()->after('rejected_by');
                }

                if (! Schema::hasColumn('users', 'rejection_reason')) {
                    $table->string('rejection_reason', 255)->nullable()->after('rejected_at');
                }

                if (! Schema::hasColumn('users', 'is_primary_notary')) {
                    $table->boolean('is_primary_notary')->default(false)->after('rejection_reason')->index();
                }

                if (! Schema::hasColumn('users', 'position')) {
                    $table->string('position', 120)->nullable()->after('phone');
                }
            });

            $driver = DB::getDriverName();

            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE users MODIFY status ENUM('pending','active','rejected','inactive','blocked','resigned') NOT NULL DEFAULT 'pending'");
            }

            DB::table('users')
                ->whereNull('approval_status')
                ->update([
                    'approval_status' => DB::raw("CASE WHEN status = 'active' THEN 'approved' WHEN status = 'rejected' THEN 'rejected' ELSE 'pending' END"),
                ]);

            DB::table('users')
                ->where('role', 'notary')
                ->where('status', 'active')
                ->update([
                    'approval_status' => 'approved',
                    'is_primary_notary' => true,
                ]);

            DB::table('users')
                ->where('role', 'user')
                ->where('status', 'active')
                ->update(['approval_status' => 'approved']);
        }
    }

    /**
     * Rollback hanya menghapus kolom tambahan, tidak menyentuh user lama.
     */
    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'approved_by',
                'rejected_by',
            ] as $foreignColumn) {
                if (Schema::hasColumn('users', $foreignColumn)) {
                    $table->dropConstrainedForeignId($foreignColumn);
                }
            }

            foreach ([
                'approval_status',
                'approved_at',
                'rejected_at',
                'rejection_reason',
                'is_primary_notary',
                'position',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY status ENUM('pending','active','blocked','resigned') NOT NULL DEFAULT 'pending'");
        }
    }
};
