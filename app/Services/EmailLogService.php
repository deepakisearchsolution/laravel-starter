<?php

namespace App\Services;

use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Builder;

class EmailLogService extends BaseService
{
    /**
     * @var list<string>
     */
    protected array $defaultRelations = ['smtpSetting:id,key,host,from_address'];

    /**
     * @var list<string>
     */
    protected array $searchableColumns = [
        EmailLog::SUBJECT,
        EmailLog::SMTP_KEY,
        EmailLog::TRACKING_ID,
    ];

    /**
     * @var list<string>
     */
    protected array $sortableColumns = [
        EmailLog::ID,
        EmailLog::MAIL_STATUS,
        EmailLog::SENT_AT,
        EmailLog::OPENED_AT,
        EmailLog::OPEN_COUNT,
        EmailLog::CREATED_AT_COL,
    ];

    public function __construct(EmailLog $model)
    {
        parent::__construct($model);
    }

    /**
     * Record an email open event from the tracking pixel.
     */
    public function markOpened(string $trackingId, ?string $ipAddress = null): void
    {
        /** @var EmailLog|null $log */
        $log = $this->model->newQuery()
            ->where(EmailLog::TRACKING_ID, $trackingId)
            ->first();

        if (! isset($log)) {
            return;
        }

        $log->forceFill([
            EmailLog::OPENED_AT => $log->opened_at ?? now(),
            EmailLog::OPEN_COUNT => ((int) $log->open_count) + 1,
            EmailLog::LAST_OPENED_IP => $ipAddress,
        ])->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['mail_status']) && $filters['mail_status'] !== '') {
            $query->where(EmailLog::MAIL_STATUS, (string) $filters['mail_status']);
        }

        if (isset($filters['smtp_key']) && $filters['smtp_key'] !== '') {
            $query->where(EmailLog::SMTP_KEY, (string) $filters['smtp_key']);
        }

        return $query;
    }
}
