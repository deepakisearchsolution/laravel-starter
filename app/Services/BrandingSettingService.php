<?php

namespace App\Services;

use App\Contracts\MediaStorageInterface;
use App\Enums\Status;
use App\Models\BrandingSetting;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BrandingSettingService extends BaseService
{
    public const PUBLIC_CACHE_KEY = 'branding_settings_public';

    /**
     * @var list<string>
     */
    private const IMAGE_FIELDS = [
        BrandingSetting::WEBSITE_LOGO,
        BrandingSetting::WEBSITE_FAVICON,
        BrandingSetting::META_FAVICON,
        BrandingSetting::APP_FAVICON,
    ];

    private MediaStorageInterface $mediaStorage;

    public function __construct(BrandingSetting $model, MediaStorageInterface $mediaStorage)
    {
        parent::__construct($model);
        $this->mediaStorage = $mediaStorage;
    }

    /**
     * Get the active branding settings (cached for public URL performance).
     */
    public function getPublicBranding(): BrandingSetting
    {
        /** @var BrandingSetting */
        return Cache::rememberForever(self::PUBLIC_CACHE_KEY, function (): BrandingSetting {
            return $this->model->newQuery()
                ->where(BrandingSetting::STATUS, Status::ACTIVE->value)
                ->latest(BrandingSetting::ID)
                ->first() ?? new BrandingSetting;
        });
    }

    /**
     * Create or update the branding settings inside a transaction and refresh public cache.
     *
     * @param  Request|array<string, mixed>|null  $request
     */
    public function saveBranding(Request|array|null $request = null): BrandingSetting
    {
        $data = $this->resolveInput($request, self::IMAGE_FIELDS);

        return DB::transaction(function () use ($data): BrandingSetting {
            /** @var BrandingSetting|null $existing */
            $existing = $this->model->newQuery()
                ->where(BrandingSetting::STATUS, Status::ACTIVE->value)
                ->latest(BrandingSetting::ID)
                ->first();

            $payload = [];

            foreach (self::IMAGE_FIELDS as $field) {
                if (isset($data[$field]) && $data[$field] instanceof UploadedFile) {
                    $oldPath = $existing?->getAttribute($field);
                    $payload[$field] = $this->mediaStorage->upload($data[$field], 'branding', $oldPath);
                }
            }

            if ($existing !== null) {
                if ($payload !== []) {
                    $existing->update($payload);
                }
                $record = $existing->fresh();
            } else {
                $payload[BrandingSetting::STATUS] = Status::ACTIVE->value;
                /** @var BrandingSetting $record */
                $record = $this->model->newQuery()->create($payload);
            }

            Cache::forget(self::PUBLIC_CACHE_KEY);

            return $record;
        });
    }
}
