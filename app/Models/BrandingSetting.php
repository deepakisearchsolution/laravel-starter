<?php

namespace App\Models;

class BrandingSetting extends BaseModel
{
    public const TABLE = 'branding_settings';

    public const NAME = 'website_logo';

    public const WEBSITE_LOGO = 'website_logo';

    public const WEBSITE_FAVICON = 'website_favicon';

    public const META_FAVICON = 'meta_favicon';

    public const APP_FAVICON = 'app_favicon';

    /**
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::WEBSITE_LOGO => 'Website Logo',
        self::WEBSITE_FAVICON => 'Website Favicon',
        self::META_FAVICON => 'Meta Favicon',
        self::APP_FAVICON => 'App Favicon',
        self::STATUS => 'Status',
    ];

    protected $table = self::TABLE;

    /**
     * @var list<string>
     */
    protected $fillable = [
        self::WEBSITE_LOGO,
        self::WEBSITE_FAVICON,
        self::META_FAVICON,
        self::APP_FAVICON,
    ];
}
