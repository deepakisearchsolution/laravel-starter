<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'app:backup {--force : Run backup even if BACKUP_ENABLED is false}';

    protected $description = 'Create a zip backup of the database and media files on the configured backup disk';

    public function handle(BackupService $backupService): int
    {
        $result = $backupService->run((bool) $this->option('force'));

        if (! $result['ran']) {
            $this->info((string) ($result['reason'] ?? 'Backup skipped.'));

            return self::SUCCESS;
        }

        $this->info("Backup created: {$result['path']} ({$result['size_bytes']} bytes)");

        return self::SUCCESS;
    }
}
