<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface MediaStorageInterface
{
    /**
     * Upload a file and optionally remove the previous file.
     */
    public function upload(UploadedFile $file, string $directory = 'uploads', ?string $oldPath = null): string;

    /**
     * Retrieve the public/accessible URL for a stored file path.
     */
    public function url(?string $path): ?string;

    /**
     * Delete a stored file if it exists.
     */
    public function delete(?string $path): bool;

    /**
     * Check whether a stored file exists.
     */
    public function exists(?string $path): bool;

    /**
     * Return the active storage driver/disk name.
     */
    public function diskName(): string;
}
