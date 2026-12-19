<?php

namespace App\Services\Storage;

use App\Contracts\MediaStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class CloudinaryMediaStorage implements MediaStorageInterface
{
    private string $cloudName;

    private string $apiKey;

    private string $apiSecret;

    private string $baseFolder;

    public function __construct()
    {
        $this->cloudName = (string) config('filesystems.disks.cloudinary.cloud_name', '');
        $this->apiKey = (string) config('filesystems.disks.cloudinary.api_key', '');
        $this->apiSecret = (string) config('filesystems.disks.cloudinary.api_secret', '');
        $this->baseFolder = trim((string) config('filesystems.disks.cloudinary.folder', ''), '/');
    }

    public function diskName(): string
    {
        return 'cloudinary';
    }

    public function upload(UploadedFile $file, string $directory = 'uploads', ?string $oldPath = null): string
    {
        $this->ensureConfigured();

        if ($oldPath !== null && $oldPath !== '') {
            $this->delete($oldPath);
        }

        $folder = trim(($this->baseFolder !== '' ? $this->baseFolder.'/' : '').trim($directory, '/'), '/');
        $publicId = Str::uuid()->toString();
        $timestamp = time();

        $paramsToSign = array_filter([
            'folder' => $folder !== '' ? $folder : null,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ], static fn ($value): bool => $value !== null);

        $signature = $this->sign($paramsToSign);

        $response = Http::asMultipart()->post(
            "https://api.cloudinary.com/v1_1/{$this->cloudName}/auto/upload",
            [
                'file' => fopen($file->getRealPath(), 'rb'),
                'api_key' => $this->apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'public_id' => $publicId,
                'folder' => $folder,
            ]
        );

        if ($response->failed()) {
            throw new RuntimeException('Cloudinary upload failed: '.$response->body());
        }

        return (string) ($response->json('public_id') ?? ($folder !== '' ? "{$folder}/{$publicId}" : $publicId));
    }

    public function url(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $cloudName = $this->cloudName;
        if ($cloudName === '') {
            return null;
        }

        return "https://res.cloudinary.com/{$cloudName}/image/upload/".ltrim($path, '/');
    }

    public function delete(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $this->ensureConfigured();

        $timestamp = time();
        $signature = $this->sign([
            'public_id' => $path,
            'timestamp' => $timestamp,
        ]);

        $response = Http::asForm()->post(
            "https://api.cloudinary.com/v1_1/{$this->cloudName}/image/destroy",
            [
                'public_id' => $path,
                'api_key' => $this->apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ]
        );

        return $response->successful() && $response->json('result') === 'ok';
    }

    public function exists(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $url = $this->url($path);

        return $url !== null && Http::head($url)->successful();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function sign(array $params): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = "{$key}={$value}";
        }

        return sha1(implode('&', $pairs).$this->apiSecret);
    }

    private function ensureConfigured(): void
    {
        if ($this->cloudName === '' || $this->apiKey === '' || $this->apiSecret === '') {
            throw new RuntimeException('Cloudinary credentials are not configured.');
        }
    }
}
