<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('document_requests')) {
            Schema::table('document_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('document_requests', 'application_document_id')) {
                    $table->foreignId('application_document_id')
                        ->nullable()
                        ->after('file_application_id')
                        ->constrained('application_documents')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('document_requests', 'client_instruction')) {
                    $table->text('client_instruction')->nullable()->after('note');
                }

                if (! Schema::hasColumn('document_requests', 'internal_note')) {
                    $table->text('internal_note')->nullable()->after('client_instruction');
                }

                if (! Schema::hasColumn('document_requests', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('internal_note');
                }

                if (! Schema::hasColumn('document_requests', 'due_date')) {
                    $table->date('due_date')->nullable()->after('rejection_reason');
                }

                if (! Schema::hasColumn('document_requests', 'verified_by')) {
                    $table->foreignId('verified_by')
                        ->nullable()
                        ->after('uploaded_at')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('document_requests', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('verified_by');
                }
            });

            $this->relaxDocumentRequestStatusColumn();

            DB::table('document_requests')
                ->whereNotNull('note')
                ->whereNull('client_instruction')
                ->orderBy('id')
                ->chunkById(500, function ($requests): void {
                    foreach ($requests as $request) {
                        DB::table('document_requests')
                            ->where('id', $request->id)
                            ->update(['client_instruction' => $request->note]);
                    }
                });

            DB::table('document_requests')
                ->where('status', 'requested')
                ->update(['status' => 'pending']);

            DB::table('document_requests')
                ->where('status', 'verified')
                ->update(['status' => 'approved']);
        }

        if (Schema::hasTable('application_documents')) {
            Schema::table('application_documents', function (Blueprint $table): void {
                if (! Schema::hasColumn('application_documents', 'document_request_id')) {
                    $table->foreignId('document_request_id')
                        ->nullable()
                        ->after('file_application_id')
                        ->constrained('document_requests')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('application_documents')) {
            Schema::table('application_documents', function (Blueprint $table): void {
                if (Schema::hasColumn('application_documents', 'document_request_id')) {
                    $table->dropConstrainedForeignId('document_request_id');
                }
            });
        }

        if (Schema::hasTable('document_requests')) {
            DB::table('document_requests')
                ->where('status', 'pending')
                ->update(['status' => 'requested']);

            DB::table('document_requests')
                ->where('status', 'approved')
                ->update(['status' => 'verified']);

            Schema::table('document_requests', function (Blueprint $table): void {
                foreach ([
                    'verified_by',
                    'application_document_id',
                ] as $column) {
                    if (Schema::hasColumn('document_requests', $column)) {
                        $table->dropConstrainedForeignId($column);
                    }
                }

                foreach ([
                    'verified_at',
                    'due_date',
                    'rejection_reason',
                    'internal_note',
                    'client_instruction',
                ] as $column) {
                    if (Schema::hasColumn('document_requests', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    private function relaxDocumentRequestStatusColumn(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE document_requests MODIFY status VARCHAR(32) NOT NULL DEFAULT 'pending'");
    }
};
