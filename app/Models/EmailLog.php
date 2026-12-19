<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends BaseModel
{
    public const TABLE = 'email_logs';

    public const NAME = 'subject';

    public const TRACKING_ID = 'tracking_id';

    public const SMTP_SETTING_ID = 'smtp_setting_id';

    public const SMTP_KEY = 'smtp_key';

    public const TO_EMAILS = 'to_emails';

    public const CC_EMAILS = 'cc_emails';

    public const BCC_EMAILS = 'bcc_emails';

    public const SUBJECT = 'subject';

    public const BODY_HTML = 'body_html';

    public const VIEW_NAME = 'view_name';

    public const VIEW_DATA = 'view_data';

    public const ATTACHMENTS = 'attachments';

    public const MAIL_STATUS = 'mail_status';

    public const ATTEMPTS = 'attempts';

    public const ERROR_MESSAGE = 'error_message';

    public const QUEUED_AT = 'queued_at';

    public const SENT_AT = 'sent_at';

    public const OPENED_AT = 'opened_at';

    public const OPEN_COUNT = 'open_count';

    public const LAST_OPENED_IP = 'last_opened_ip';

    public const METADATA = 'metadata';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    /**
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::TRACKING_ID => 'Tracking ID',
        self::SMTP_KEY => 'SMTP Key',
        self::TO_EMAILS => 'To',
        self::CC_EMAILS => 'CC',
        self::BCC_EMAILS => 'BCC',
        self::SUBJECT => 'Subject',
        self::MAIL_STATUS => 'Mail Status',
        self::ATTEMPTS => 'Attempts',
        self::SENT_AT => 'Sent At',
        self::OPENED_AT => 'Opened At',
        self::OPEN_COUNT => 'Open Count',
    ];

    protected $table = self::TABLE;

    /**
     * @var list<string>
     */
    protected $fillable = [
        self::TRACKING_ID,
        self::SMTP_SETTING_ID,
        self::SMTP_KEY,
        self::TO_EMAILS,
        self::CC_EMAILS,
        self::BCC_EMAILS,
        self::SUBJECT,
        self::BODY_HTML,
        self::VIEW_NAME,
        self::VIEW_DATA,
        self::ATTACHMENTS,
        self::MAIL_STATUS,
        self::ATTEMPTS,
        self::ERROR_MESSAGE,
        self::QUEUED_AT,
        self::SENT_AT,
        self::OPENED_AT,
        self::OPEN_COUNT,
        self::LAST_OPENED_IP,
        self::METADATA,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::TO_EMAILS => 'array',
            self::CC_EMAILS => 'array',
            self::BCC_EMAILS => 'array',
            self::VIEW_DATA => 'array',
            self::ATTACHMENTS => 'array',
            self::METADATA => 'array',
            self::ATTEMPTS => 'integer',
            self::OPEN_COUNT => 'integer',
            self::QUEUED_AT => 'datetime',
            self::SENT_AT => 'datetime',
            self::OPENED_AT => 'datetime',
        ];
    }

    public function smtpSetting(): BelongsTo
    {
        return $this->belongsTo(SmtpSetting::class, self::SMTP_SETTING_ID);
    }
}
