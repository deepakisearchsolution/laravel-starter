<?php

namespace App\Services;

use App\Contracts\MediaStorageInterface;
use Illuminate\Http\UploadedFile;

class FileUploadService
{
    private MediaStorageInterface $storage;

    public function __construct(MediaStorageInterface $storage)
    {
        $this->storage = $storage;
    }

    public function defaultDisk(): string
    {
        return $this->storage->diskName();
    }

    public function upload(UploadedFile $file, string $directory = 'uploads', ?string $oldPath = null): string
    {
        return $this->storage->upload($file, $directory, $oldPath);
    }

    public function delete(?string $path): bool
    {
        return $this->storage->delete($path);
    }

    public function url(?string $path): ?string
    {
        return $this->storage->url($path);
    }

    public function exists(?string $path): bool
    {
        return $this->storage->exists($path);
    }
}
