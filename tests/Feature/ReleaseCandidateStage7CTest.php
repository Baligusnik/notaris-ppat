<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReleaseCandidateStage7CTest extends TestCase
{
    public function test_stage_7c_uat_package_and_release_limits_are_documented(): void
    {
        $this->assertFileExists(base_path('docs/uat/UAT_INSTRUCTIONS.md'));
        $this->assertFileExists(base_path('docs/uat/UAT_STAFF_ADMIN.md'));
        $this->assertFileExists(base_path('docs/uat/UAT_NOTARY.md'));
        $this->assertFileExists(base_path('docs/uat/UAT_CLIENT.md'));
        $this->assertFileExists(base_path('docs/uat/UAT_RESULT_TEMPLATE.csv'));

        $this->assertSame(500, config('noms.pdf_export_max_entries'));
        $this->assertSame(1000, config('noms.xlsx_export_max_entries'));
        $this->assertStringContainsString('NOMS_PDF_EXPORT_MAX_ENTRIES=500', File::get(base_path('.env.example')));
        $this->assertStringContainsString('NOMS_XLSX_EXPORT_MAX_ENTRIES=1000', File::get(base_path('.env.example')));
    }

    public function test_stage_7c_commands_run_on_small_safe_fixtures(): void
    {
        $csv = storage_path('framework/testing-uat-results.csv');
        File::put($csv, "tester_name,role,scenario_id,scenario_name,result,score_1_5,comment\nTester,client,CL-001,Login,pass,5,OK\nTester,client,CL-002,Tracking,pass,4,Catatan kecil\n");

        $this->artisan('noms:calculate-uat-results', ['path' => $csv])
            ->assertSuccessful();

        $this->artisan('noms:stress-renderers', ['--pdf' => '0', '--xlsx' => '0'])
            ->assertSuccessful();

        File::delete($csv);
    }
}
