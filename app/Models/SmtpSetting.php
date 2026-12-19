<?php

namespace App\Models;

class SmtpSetting extends BaseModel
{
    public const TABLE = 'smtp_settings';

    public const NAME = 'key';

    public const KEY = 'key';

    public const MAILER = 'mailer';

    public const HOST = 'host';

    public const PORT = 'port';

    public const USERNAME = 'username';

    public const PASSWORD = 'password';

    public const ENCRYPTION = 'encryption';

    public const FROM_ADDRESS = 'from_address';

    public const FROM_NAME = 'from_name';

    public const REPLY_TO_ADDRESS = 'reply_to_address';

    public const REPLY_TO_NAME = 'reply_to_name';

    public const IS_DEFAULT = 'is_default';

    /**
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::KEY => 'Key',
        self::MAILER => 'Mailer',
        self::HOST => 'Host',
        self::PORT => 'Port',
        self::FROM_ADDRESS => 'From Address',
        self::FROM_NAME => 'From Name',
        self::IS_DEFAULT => 'Default',
        self::STATUS => 'Status',
    ];

    protected $table = self::TABLE;

    /**
     * @var list<string>
     */
    protected $fillable = [
        self::KEY,
        self::MAILER,
        self::HOST,
        self::PORT,
        self::USERNAME,
        self::PASSWORD,
        self::ENCRYPTION,
        self::FROM_ADDRESS,
        self::FROM_NAME,
        self::REPLY_TO_ADDRESS,
        self::REPLY_TO_NAME,
        self::IS_DEFAULT,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        self::PASSWORD,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::PORT => 'integer',
            self::PASSWORD => 'encrypted',
            self::IS_DEFAULT => 'boolean',
        ];
    }
}
