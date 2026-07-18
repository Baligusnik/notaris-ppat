<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->relaxSqliteTables();

            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'client'");
        DB::statement("ALTER TABLE users MODIFY status VARCHAR(32) NOT NULL DEFAULT 'active'");
        DB::statement("ALTER TABLE users MODIFY approval_status VARCHAR(32) NULL");
        DB::statement("ALTER TABLE file_applications MODIFY status VARCHAR(40) NOT NULL DEFAULT 'submitted'");
        DB::statement("ALTER TABLE file_progress_steps MODIFY status VARCHAR(40) NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE appointments MODIFY status VARCHAR(40) NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'user'");
        DB::statement("ALTER TABLE users MODIFY status VARCHAR(32) NOT NULL DEFAULT 'active'");
        DB::statement("ALTER TABLE users MODIFY approval_status VARCHAR(32) NULL");
        DB::statement("ALTER TABLE file_applications MODIFY status VARCHAR(40) NOT NULL DEFAULT 'submitted'");
        DB::statement("ALTER TABLE file_progress_steps MODIFY status VARCHAR(40) NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE appointments MODIFY status VARCHAR(40) NOT NULL DEFAULT 'requested'");
    }

    private function relaxSqliteTables(): void
    {
        DB::statement('PRAGMA foreign_keys=OFF');

        DB::statement(<<<'SQL'
CREATE TABLE users_relaxed (
    id integer primary key autoincrement not null,
    name varchar not null,
    email varchar not null,
    phone varchar null,
    position varchar null,
    role varchar not null default 'client',
    status varchar not null default 'active',
    approval_status varchar null,
    approved_by integer null,
    approved_at datetime null,
    rejected_by integer null,
    rejected_at datetime null,
    rejection_reason varchar null,
    is_primary_notary tinyint(1) not null default 0,
    device_token varchar null,
    last_login_at datetime null,
    email_verified_at datetime null,
    password varchar not null,
    remember_token varchar null,
    created_at datetime null,
    updated_at datetime null
)
SQL);
        DB::statement(<<<'SQL'
INSERT INTO users_relaxed (id,name,email,phone,position,role,status,approval_status,approved_by,approved_at,rejected_by,rejected_at,rejection_reason,is_primary_notary,device_token,last_login_at,email_verified_at,password,remember_token,created_at,updated_at)
SELECT id,name,email,phone,position,role,status,approval_status,approved_by,approved_at,rejected_by,rejected_at,rejection_reason,is_primary_notary,device_token,last_login_at,email_verified_at,password,remember_token,created_at,updated_at FROM users
SQL);
        DB::statement('DROP TABLE users');
        DB::statement('ALTER TABLE users_relaxed RENAME TO users');
        DB::statement('CREATE UNIQUE INDEX users_email_unique ON users (email)');

        DB::statement(<<<'SQL'
CREATE TABLE file_applications_relaxed (
    id integer primary key autoincrement not null,
    user_id integer null,
    office_service_id integer null,
    service_code varchar null,
    file_number varchar not null,
    tracking_code varchar not null,
    applicant_name varchar null,
    applicant_phone varchar null,
    applicant_email varchar null,
    status varchar not null default 'submitted',
    current_step integer null,
    note_for_staff text null,
    transaction_data text null,
    submitted_at datetime null,
    completed_at datetime null,
    created_at datetime null,
    updated_at datetime null
)
SQL);
        DB::statement(<<<'SQL'
INSERT INTO file_applications_relaxed (id,user_id,office_service_id,service_code,file_number,tracking_code,applicant_name,applicant_phone,applicant_email,status,current_step,note_for_staff,transaction_data,submitted_at,completed_at,created_at,updated_at)
SELECT id,user_id,office_service_id,service_code,file_number,tracking_code,applicant_name,applicant_phone,applicant_email,status,current_step,note_for_staff,transaction_data,submitted_at,completed_at,created_at,updated_at FROM file_applications
SQL);
        DB::statement('DROP TABLE file_applications');
        DB::statement('ALTER TABLE file_applications_relaxed RENAME TO file_applications');
        DB::statement('CREATE UNIQUE INDEX file_applications_file_number_unique ON file_applications (file_number)');
        DB::statement('CREATE UNIQUE INDEX file_applications_tracking_code_unique ON file_applications (tracking_code)');

        DB::statement(<<<'SQL'
CREATE TABLE file_progress_steps_relaxed (
    id integer primary key autoincrement not null,
    file_application_id integer not null,
    position integer not null,
    title varchar not null,
    status varchar not null default 'pending',
    admin_note text null,
    public_note text null,
    internal_note text null,
    updated_by integer null,
    started_at datetime null,
    finished_at datetime null,
    created_at datetime null,
    updated_at datetime null
)
SQL);
        DB::statement(<<<'SQL'
INSERT INTO file_progress_steps_relaxed (id,file_application_id,position,title,status,admin_note,public_note,internal_note,updated_by,started_at,finished_at,created_at,updated_at)
SELECT id,file_application_id,position,title,status,admin_note,public_note,internal_note,updated_by,started_at,finished_at,created_at,updated_at FROM file_progress_steps
SQL);
        DB::statement('DROP TABLE file_progress_steps');
        DB::statement('ALTER TABLE file_progress_steps_relaxed RENAME TO file_progress_steps');

        DB::statement(<<<'SQL'
CREATE TABLE appointments_relaxed (
    id integer primary key autoincrement not null,
    file_application_id integer null,
    user_id integer null,
    title varchar not null,
    appointment_date date not null,
    appointment_time time not null,
    mode varchar not null default 'office',
    status varchar not null default 'pending',
    feedback text null,
    approved_by integer null,
    created_at datetime null,
    updated_at datetime null
)
SQL);
        DB::statement(<<<'SQL'
INSERT INTO appointments_relaxed (id,file_application_id,user_id,title,appointment_date,appointment_time,mode,status,feedback,approved_by,created_at,updated_at)
SELECT id,file_application_id,user_id,title,appointment_date,appointment_time,mode,status,feedback,approved_by,created_at,updated_at FROM appointments
SQL);
        DB::statement('DROP TABLE appointments');
        DB::statement('ALTER TABLE appointments_relaxed RENAME TO appointments');
        DB::statement('CREATE UNIQUE INDEX appointments_slot_unique ON appointments (appointment_date, appointment_time, mode)');

        DB::statement('PRAGMA foreign_keys=ON');
    }
};
