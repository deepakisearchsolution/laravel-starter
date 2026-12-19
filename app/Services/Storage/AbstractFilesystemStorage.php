<?php

namespace App\Services\Storage;

use App\Contracts\MediaStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class AbstractFilesystemStorage implements MediaStorageInterface
{
    abstract protected function disk(): string;

    public function diskName(): string
    {
        return $this->disk();
    }

    public function upload(UploadedFile $file, string $directory = 'uploads', ?string $oldPath = null): string
    {
        if ($oldPath !== null && $oldPath !== '') {
            $this->delete($oldPath);
        }

        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $file->storeAs(trim($directory, '/'), $filename, $this->disk());
    }

    public function url(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::disk($this->disk())->url($path);
    }

    public function delete(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $storage = Storage::disk($this->disk());

        return $storage->exists($path) ? $storage->delete($path) : false;
    }

    public function exists(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        return Storage::disk($this->disk())->exists($path);
    }
}
