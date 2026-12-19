<?php

namespace App\Services\Storage;

class LocalMediaStorage extends AbstractFilesystemStorage
{
    private string $disk;

    public function __construct(?string $disk = null)
    {
        $this->disk = $disk ?: (string) config('filesystems.media_disk', 'public');
    }

    protected function disk(): string
    {
        return $this->disk;
    }
}
