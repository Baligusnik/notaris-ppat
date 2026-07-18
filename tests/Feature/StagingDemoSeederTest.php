<?php

namespace Tests\Feature;

use Database\Seeders\StagingDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StagingDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_demo_seeder_creates_representative_non_production_data(): void
    {
        Storage::fake('private');

        $this->seed(StagingDemoSeeder::class);

        $this->assertDatabaseCount('users', 8);
        $this->assertDatabaseHas('users', [
            'email' => 'staff-pending@example.test',
            'role' => 'staff',
            'approval_status' => 'pending',
        ]);
        $this->assertSame(12, DB::table('file_applications')->count());
        $this->assertSame(12, DB::table('application_parties')->where('party_role', 'pihak_pertama')->count());
        $this->assertGreaterThanOrEqual(4, DB::table('document_requests')->count());
        $this->assertGreaterThanOrEqual(3, DB::table('application_documents')->count());
        $this->assertSame(5, DB::table('appointments')->count());
        $this->assertSame(3, DB::table('repertorium_periods')->count());
        $this->assertSame(2, DB::table('deed_numberings')->count());
        $this->assertSame(3, DB::table('notifications')->count());
        $this->assertGreaterThan(90, DB::table('service_workflow_steps')->count());
    }
}
