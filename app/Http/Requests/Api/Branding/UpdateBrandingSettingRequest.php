<?php

namespace App\Http\Requests\Api\Branding;

use App\Http\Requests\Api\BaseRequest;
use App\Models\BrandingSetting;
use App\Support\ValidationRules;

class UpdateBrandingSettingRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            BrandingSetting::WEBSITE_LOGO => ValidationRules::image(),
            BrandingSetting::WEBSITE_FAVICON => ValidationRules::favicon(),
            BrandingSetting::META_FAVICON => ValidationRules::favicon(),
            BrandingSetting::APP_FAVICON => ValidationRules::favicon(),
        ];
    }
}
