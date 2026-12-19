<?php

namespace App\Http\Resources;

use App\Models\BrandingSetting;
use Illuminate\Http\Request;

class BrandingSettingResource extends BaseResource
{
    /**
     * @return array<string, mixed>
     */
    protected function toDetail(Request $request): array
    {
        return [
            BrandingSetting::ID => $this->{BrandingSetting::ID},
            BrandingSetting::WEBSITE_LOGO => getMediaUrl($this->{BrandingSetting::WEBSITE_LOGO}),
            BrandingSetting::WEBSITE_FAVICON => getMediaUrl($this->{BrandingSetting::WEBSITE_FAVICON}),
            BrandingSetting::META_FAVICON => getMediaUrl($this->{BrandingSetting::META_FAVICON}),
            BrandingSetting::APP_FAVICON => getMediaUrl($this->{BrandingSetting::APP_FAVICON}),
            BrandingSetting::UPDATED_AT_COL => formatAppDate($this->{BrandingSetting::UPDATED_AT_COL}, 'datetime'),
            'updated_at_formatted' => formatAppDate($this->{BrandingSetting::UPDATED_AT_COL}, 'display'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function toPublic(Request $request): array
    {
        return [
            BrandingSetting::WEBSITE_LOGO => getMediaUrl($this->{BrandingSetting::WEBSITE_LOGO}),
            BrandingSetting::WEBSITE_FAVICON => getMediaUrl($this->{BrandingSetting::WEBSITE_FAVICON}),
            BrandingSetting::META_FAVICON => getMediaUrl($this->{BrandingSetting::META_FAVICON}),
            BrandingSetting::APP_FAVICON => getMediaUrl($this->{BrandingSetting::APP_FAVICON}),
        ];
    }
}
