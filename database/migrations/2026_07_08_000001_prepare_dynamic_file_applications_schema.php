<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('file_applications')) {
            Schema::table('file_applications', function (Blueprint $table): void {
                if (! Schema::hasColumn('file_applications', 'service_code')) {
                    $table->string('service_code')->nullable()->after('office_service_id')->index();
                }

                if (! Schema::hasColumn('file_applications', 'applicant_name')) {
                    $table->string('applicant_name')->nullable()->after('tracking_code');
                }

                if (! Schema::hasColumn('file_applications', 'applicant_phone')) {
                    $table->string('applicant_phone')->nullable()->after('applicant_name');
                }

                if (! Schema::hasColumn('file_applications', 'current_step')) {
                    $table->unsignedInteger('current_step')->nullable()->after('status');
                }

                if (! Schema::hasColumn('file_applications', 'note_for_staff')) {
                    $table->text('note_for_staff')->nullable()->after('current_step');
                }

                if (! Schema::hasColumn('file_applications', 'transaction_data')) {
                    $table->json('transaction_data')->nullable()->after('note_for_staff');
                }

                if (! Schema::hasColumn('file_applications', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable()->after('transaction_data');
                }
            });
        }

        if (! Schema::hasTable('application_parties')) {
            Schema::create('application_parties', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('file_application_id')->index()->constrained()->cascadeOnDelete();
                $table->string('party_role')->index();
                $table->string('party_type')->default('perorangan')->index();
                $table->string('name')->nullable();
                $table->string('nik')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->string('marital_status')->nullable();
                $table->string('spouse_name')->nullable();
                $table->string('spouse_nik')->nullable();
                $table->string('company_name')->nullable();
                $table->string('company_npwp')->nullable();
                $table->string('position')->nullable();
                $table->boolean('is_power_of_attorney')->default(false);
                $table->string('power_of_attorney_name')->nullable();
                $table->string('power_of_attorney_nik')->nullable();
                $table->json('extra_data')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('application_documents')) {
            Schema::create('application_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('file_application_id')->index()->constrained()->cascadeOnDelete();
                $table->string('document_name');
                $table->string('document_type')->nullable();
                $table->string('file_path')->nullable();
                $table->string('original_name')->nullable();
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('status')->default('pending')->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_workflow_steps')) {
            Schema::create('service_workflow_steps', function (Blueprint $table): void {
                $table->id();
                $table->string('service_code')->index();
                $table->unsignedInteger('step_number');
                $table->string('step_name');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['service_code', 'step_number']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_workflow_steps');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('application_parties');

        if (Schema::hasTable('file_applications')) {
            Schema::table('file_applications', function (Blueprint $table): void {
                foreach ([
                    'service_code',
                    'current_step',
                    'note_for_staff',
                    'transaction_data',
                ] as $column) {
                    if (Schema::hasColumn('file_applications', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
