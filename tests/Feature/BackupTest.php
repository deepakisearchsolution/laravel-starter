<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_backup_is_skipped_when_disabled_in_config(): void
    {
        Storage::fake('local');
        config([
            'backup.enabled' => false,
            'backup.disk' => 'local',
        ]);

        $this->artisan('app:backup')
            ->expectsOutputToContain('Backup is disabled')
            ->assertSuccessful();

        $this->assertEmpty(Storage::disk('local')->allFiles('backups'));
    }

    public function test_backup_creates_zip_with_database_and_media_on_configured_disk(): void
    {
        Storage::fake('public');
        Storage::fake('s3');

        Storage::disk('public')->put('avatars/sample.jpg', 'fake-image-content');

        config([
            'backup.enabled' => true,
            'backup.disk' => 's3',
            'backup.path' => 'backups',
            'filesystems.media_disk' => 'public',
        ]);

        $this->artisan('app:backup')
            ->expectsOutputToContain('Backup created:')
            ->assertSuccessful();

        $files = Storage::disk('s3')->files('backups');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.zip', $files[0]);
    }
}
