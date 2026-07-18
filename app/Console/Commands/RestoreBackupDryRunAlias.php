<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class RestoreBackupDryRunAlias extends Command
{
    protected $signature = 'noms:restore-backup-dry-run {backup : ID atau UUID backup}';

    protected $description = 'Alias aman untuk restore backup dry-run tanpa mengubah database/file aktif.';

    public function handle(): int
    {
        return Artisan::call('noms:restore-backup', [
            'backup' => $this->argument('backup'),
            '--dry-run' => true,
        ], $this->output);
    }
}
