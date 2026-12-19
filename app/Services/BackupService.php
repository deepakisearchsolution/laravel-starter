<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class BackupService
{
    public function run(bool $force = false): array
    {
        if (! $force && ! config('backup.enabled', false)) {
            Log::info('Automated backup skipped because BACKUP_ENABLED is false.');

            return [
                'ran' => false,
                'reason' => 'Backup is disabled (BACKUP_ENABLED=false).',
            ];
        }

        $tempZipPath = storage_path('app/backup_'.Str::uuid()->toString().'.zip');
        $tempSqlPath = null;

        try {
            $zip = new ZipArchive;
            if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create backup zip archive.');
            }

            $tempSqlPath = $this->addDatabaseToZip($zip);

            $this->addMediaToZip($zip);

            $zipPassword = (string) config('backup.zip_password', '');
            if ($zipPassword !== '') {
                $zip->setPassword($zipPassword);
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if ($entryName !== false) {
                        $zip->setEncryptionName($entryName, ZipArchive::EM_AES_256);
                    }
                }
            }

            $zip->close();

            $targetDisk = (string) config('backup.disk', 'local');
            $targetDir = trim((string) config('backup.path', 'backups'), '/');
            $filename = 'backup_'.now()->format('Y-m-d_H-i-s').'.zip';
            $destination = $targetDir !== '' ? "{$targetDir}/{$filename}" : $filename;

            $stream = fopen($tempZipPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Unable to read temporary backup archive.');
            }

            try {
                Storage::disk($targetDisk)->put($destination, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $sizeBytes = (int) filesize($tempZipPath);
            $deletedOld = $this->cleanupOldBackups($targetDisk, $targetDir);

            Log::info('Backup completed successfully.', [
                'disk' => $targetDisk,
                'path' => $destination,
                'size_bytes' => $sizeBytes,
                'deleted_old' => $deletedOld,
            ]);

            return [
                'ran' => true,
                'path' => $destination,
                'size_bytes' => $sizeBytes,
                'deleted_old' => $deletedOld,
            ];
        } catch (Throwable $e) {
            Log::error('Backup failed.', ['error' => $e->getMessage()]);

            throw $e;
        } finally {
            if ($tempSqlPath !== null && is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
            if (is_file($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }
    }

    private function addDatabaseToZip(ZipArchive $zip): ?string
    {
        $connectionName = (string) config('database.default');
        $config = (array) config("database.connections.{$connectionName}", []);
        $driver = (string) ($config['driver'] ?? '');

        if ($driver === 'sqlite') {
            $dbPath = (string) ($config['database'] ?? '');
            if ($dbPath !== '' && $dbPath !== ':memory:' && is_file($dbPath)) {
                $zip->addFile($dbPath, 'database/database.sqlite');
            } else {
                $zip->addFromString('database/sqlite_info.txt', "SQLite database: {$dbPath}\n");
            }

            return null;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $tempSqlPath = storage_path('app/db_dump_'.Str::uuid()->toString().'.sql');
            $mysqldump = $this->resolveMysqldumpBinary();

            if ($mysqldump !== null) {
                $process = new Process([
                    $mysqldump,
                    '--single-transaction',
                    '--quick',
                    '-h', (string) ($config['host'] ?? '127.0.0.1'),
                    '-P', (string) ($config['port'] ?? '3306'),
                    '-u', (string) ($config['username'] ?? 'root'),
                    (string) ($config['database'] ?? ''),
                ], null, [
                    'MYSQL_PWD' => (string) ($config['password'] ?? ''),
                ]);

                $process->setTimeout(300);
                $process->run();

                if ($process->isSuccessful()) {
                    file_put_contents($tempSqlPath, $process->getOutput());
                    $zip->addFile($tempSqlPath, 'database/database.sql');

                    return $tempSqlPath;
                }
            }

            $this->dumpMysqlViaPdo($connectionName, $tempSqlPath);
            $zip->addFile($tempSqlPath, 'database/database.sql');

            return $tempSqlPath;
        }

        $zip->addFromString('database/info.txt', "Unsupported driver for automated dump: {$driver}\n");

        return null;
    }

    private function resolveMysqldumpBinary(): ?string
    {
        $configured = config('backup.mysqldump_path');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        // Auto-detect XAMPP / sibling mysql/bin/mysqldump.exe relative to PHP binary
        $phpDir = dirname(PHP_BINARY);
        $candidates = [
            $phpDir.DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'mysql'.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'D:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
        ];

        foreach ($candidates as $candidate) {
            $resolved = realpath($candidate);
            if ($resolved !== false && is_file($resolved)) {
                return $resolved;
            }
        }

        $lookup = PHP_OS_FAMILY === 'Windows' ? ['where', 'mysqldump'] : ['which', 'mysqldump'];
        $check = new Process($lookup);
        $check->run();

        if ($check->isSuccessful()) {
            $found = trim(strtok($check->getOutput(), "\r\n") ?: '');
            if ($found !== '' && is_file($found)) {
                return $found;
            }
        }

        return null;
    }

    private function dumpMysqlViaPdo(string $connectionName, string $outputPath): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $handle = fopen($outputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Unable to write PDO database dump.');
        }

        try {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? '';

                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

                $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $columns = implode('`, `', array_keys($row));
                    $values = implode(', ', array_map(
                        static fn (mixed $val): string => $val === null ? 'NULL' : $pdo->quote((string) $val),
                        array_values($row)
                    ));
                    fwrite($handle, "INSERT INTO `{$table}` (`{$columns}`) VALUES ({$values});\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    private function addMediaToZip(ZipArchive $zip): void
    {
        $mediaDisk = (string) config('filesystems.media_disk', 'public');
        $disk = Storage::disk($mediaDisk);

        foreach ($disk->allFiles() as $file) {
            if ($file === '.gitignore') {
                continue;
            }

            $contents = $disk->get($file);
            if ($contents !== null) {
                $zip->addFromString('media/'.ltrim($file, '/'), $contents);
            }
        }
    }

    private function cleanupOldBackups(string $diskName, string $directory): int
    {
        $retentionDays = max((int) config('backup.retention_days', 14), 1);
        $cutoffTimestamp = now()->subDays($retentionDays)->getTimestamp();
        $disk = Storage::disk($diskName);
        $deleted = 0;

        foreach ($disk->files($directory) as $file) {
            if (! str_ends_with($file, '.zip')) {
                continue;
            }

            if ($disk->lastModified($file) < $cutoffTimestamp) {
                $disk->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
