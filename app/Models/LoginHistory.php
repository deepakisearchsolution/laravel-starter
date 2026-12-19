<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginHistory extends BaseModel
{
    public const TABLE = 'login_histories';

    public const NAME = 'email';

    public const USER_ID = 'user_id';

    public const EMAIL = 'email';

    public const TOKEN_ID = 'token_id';

    public const LOGIN_STATUS = 'login_status';

    public const FAILURE_REASON = 'failure_reason';

    public const IP_ADDRESS = 'ip_address';

    public const USER_AGENT = 'user_agent';

    public const DEVICE_NAME = 'device_name';

    public const DEVICE_TYPE = 'device_type';

    public const BROWSER = 'browser';

    public const PLATFORM = 'platform';

    public const COUNTRY = 'country';

    public const CITY = 'city';

    public const LOCATION = 'location';

    public const METADATA = 'metadata';

    public const LOGGED_IN_AT = 'logged_in_at';

    public const LOGGED_OUT_AT = 'logged_out_at';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_LOGGED_OUT = 'logged_out';

    /**
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::USER_ID => 'User ID',
        self::EMAIL => 'Email',
        self::LOGIN_STATUS => 'Login Status',
        self::FAILURE_REASON => 'Failure Reason',
        self::IP_ADDRESS => 'IP Address',
        self::DEVICE_NAME => 'Device Name',
        self::DEVICE_TYPE => 'Device Type',
        self::BROWSER => 'Browser',
        self::PLATFORM => 'Platform',
        self::LOCATION => 'Location',
        self::LOGGED_IN_AT => 'Logged In At',
        self::LOGGED_OUT_AT => 'Logged Out At',
    ];

    protected $table = self::TABLE;

    /**
     * @var list<string>
     */
    protected $fillable = [
        self::USER_ID,
        self::EMAIL,
        self::TOKEN_ID,
        self::LOGIN_STATUS,
        self::FAILURE_REASON,
        self::IP_ADDRESS,
        self::USER_AGENT,
        self::DEVICE_NAME,
        self::DEVICE_TYPE,
        self::BROWSER,
        self::PLATFORM,
        self::COUNTRY,
        self::CITY,
        self::LOCATION,
        self::METADATA,
        self::LOGGED_IN_AT,
        self::LOGGED_OUT_AT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::METADATA => 'array',
            self::LOGGED_IN_AT => 'datetime',
            self::LOGGED_OUT_AT => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, self::USER_ID);
    }
}
