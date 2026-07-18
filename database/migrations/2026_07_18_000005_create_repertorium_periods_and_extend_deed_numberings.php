<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('repertorium_periods')) {
            Schema::create('repertorium_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 40)->index();
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->index();
                $table->string('status', 24)->default('open')->index();
                $table->timestamp('opened_at')->nullable();
                $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('locked_at')->nullable();
                $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('lock_reason')->nullable();
                $table->timestamps();

                $table->unique(['type', 'year', 'month']);
                $table->index(['type', 'year', 'month', 'status'], 'repertorium_period_lookup_idx');
            });
        }

        Schema::table('deed_numberings', function (Blueprint $table): void {
            if (! Schema::hasColumn('deed_numberings', 'repertorium_period_id')) {
                $table->foreignId('repertorium_period_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('repertorium_periods')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('deed_numberings', 'type')) {
                $table->string('type', 40)->nullable()->after('category')->index();
            }

            if (! Schema::hasColumn('deed_numberings', 'sequence_number')) {
                $table->unsignedInteger('sequence_number')->nullable()->after('serial_number');
            }

            if (! Schema::hasColumn('deed_numberings', 'entry_date')) {
                $table->date('entry_date')->nullable()->after('deed_date')->index();
            }

            if (! Schema::hasColumn('deed_numberings', 'application_id')) {
                $table->foreignId('application_id')->nullable()->after('entry_date')->constrained('file_applications')->nullOnDelete();
            }

            if (! Schema::hasColumn('deed_numberings', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('deed_numberings', 'status')) {
                $table->string('status', 24)->default('active')->after('updated_by')->index();
            }

            if (! Schema::hasColumn('deed_numberings', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('status');
            }

            if (! Schema::hasColumn('deed_numberings', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('void_reason');
            }

            if (! Schema::hasColumn('deed_numberings', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('deed_numberings', 'remarks')) {
                $table->text('remarks')->nullable()->after('note');
            }

            if (! Schema::hasColumn('deed_numberings', 'party_names')) {
                $table->json('party_names')->nullable()->after('remarks');
            }

            if (! Schema::hasColumn('deed_numberings', 'document_title')) {
                $table->string('document_title')->nullable()->after('party_names');
            }

            if (! Schema::hasColumn('deed_numberings', 'object_summary')) {
                $table->text('object_summary')->nullable()->after('document_title');
            }

            if (! Schema::hasColumn('deed_numberings', 'transaction_summary')) {
                $table->text('transaction_summary')->nullable()->after('object_summary');
            }

            if (! Schema::hasColumn('deed_numberings', 'metadata')) {
                $table->json('metadata')->nullable()->after('extra_data');
            }
        });

        Schema::table('deed_numberings', function (Blueprint $table): void {
            $table->unique(['repertorium_period_id', 'sequence_number'], 'deed_period_sequence_unique');
            $table->unique(['repertorium_period_id', 'monthly_number'], 'deed_period_monthly_unique');
            $table->index(['type', 'entry_date'], 'deed_type_entry_date_idx');
            $table->index(['status', 'repertorium_period_id'], 'deed_status_period_idx');
        });
    }

    public function down(): void
    {
        Schema::table('deed_numberings', function (Blueprint $table): void {
            $table->dropUnique('deed_period_sequence_unique');
            $table->dropUnique('deed_period_monthly_unique');
            $table->dropIndex('deed_type_entry_date_idx');
            $table->dropIndex('deed_status_period_idx');
        });

        Schema::table('deed_numberings', function (Blueprint $table): void {
            foreach ([
                'repertorium_period_id',
                'application_id',
                'updated_by',
                'voided_by',
            ] as $column) {
                if (Schema::hasColumn('deed_numberings', $column)) {
                    $table->dropForeign([$column]);
                }
            }
        });

        Schema::table('deed_numberings', function (Blueprint $table): void {
            foreach ([
                'metadata',
                'transaction_summary',
                'object_summary',
                'document_title',
                'party_names',
                'remarks',
                'voided_by',
                'voided_at',
                'void_reason',
                'status',
                'updated_by',
                'application_id',
                'entry_date',
                'sequence_number',
                'type',
                'repertorium_period_id',
            ] as $column) {
                if (Schema::hasColumn('deed_numberings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('repertorium_periods');
    }
};
