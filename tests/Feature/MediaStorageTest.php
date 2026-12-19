<?php

namespace Tests\Feature;

use App\Contracts\MediaStorageInterface;
use App\Services\Storage\CloudinaryMediaStorage;
use App\Services\Storage\LocalMediaStorage;
use App\Services\Storage\S3MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    public function test_local_media_storage_and_helpers_work_seamlessly(): void
    {
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);

        $this->assertInstanceOf(LocalMediaStorage::class, app(MediaStorageInterface::class));
        $this->assertSame('public', activeMediaDisk());

        $file = UploadedFile::fake()->image('student.jpg', 100, 100);
        $path = uploadMedia($file, 'students');

        Storage::disk('public')->assertExists($path);
        $this->assertNotNull(getMediaUrl($path));
        $this->assertTrue(deleteMedia($path));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_s3_media_storage_resolves_when_media_disk_is_s3(): void
    {
        Storage::fake('s3');
        config(['filesystems.media_disk' => 's3']);

        $storage = app(MediaStorageInterface::class);
        $this->assertInstanceOf(S3MediaStorage::class, $storage);
        $this->assertSame('s3', $storage->diskName());

        $file = UploadedFile::fake()->image('teacher.png', 100, 100);
        $path = uploadMedia($file, 'teachers');

        Storage::disk('s3')->assertExists($path);
        $this->assertTrue(deleteMedia($path));
        Storage::disk('s3')->assertMissing($path);
    }

    public function test_cloudinary_media_storage_resolves_and_handles_upload_url_and_delete(): void
    {
        config([
            'filesystems.media_disk' => 'cloudinary',
            'filesystems.disks.cloudinary.cloud_name' => 'demo-cloud',
            'filesystems.disks.cloudinary.api_key' => '123456',
            'filesystems.disks.cloudinary.api_secret' => 'secret',
            'filesystems.disks.cloudinary.folder' => 'school',
        ]);

        Http::fake([
            'https://api.cloudinary.com/v1_1/demo-cloud/auto/upload' => Http::response([
                'public_id' => 'school/avatars/abc123',
            ], 200),
            'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy' => Http::response([
                'result' => 'ok',
            ], 200),
        ]);

        $storage = app(MediaStorageInterface::class);
        $this->assertInstanceOf(CloudinaryMediaStorage::class, $storage);
        $this->assertSame('cloudinary', $storage->diskName());

        $file = UploadedFile::fake()->image('logo.png', 100, 100);
        $publicId = uploadMedia($file, 'avatars');

        $this->assertSame('school/avatars/abc123', $publicId);
        $this->assertSame(
            'https://res.cloudinary.com/demo-cloud/image/upload/school/avatars/abc123',
            getMediaUrl($publicId)
        );
        $this->assertTrue(deleteMedia($publicId));
    }
}
