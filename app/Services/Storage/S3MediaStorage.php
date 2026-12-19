<?php

namespace App\Services\Storage;

class S3MediaStorage extends AbstractFilesystemStorage
{
    protected function disk(): string
    {
        return 's3';
    }
}
