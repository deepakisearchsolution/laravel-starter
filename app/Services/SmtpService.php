<?php

namespace App\Services;

use App\Enums\Status;
use App\Mail\DynamicMail;
use App\Models\EmailLog;
use App\Models\SmtpSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SmtpService extends BaseService
{
    /**
     * @var list<string>
     */
    protected array $searchableColumns = [
        SmtpSetting::KEY,
        SmtpSetting::HOST,
        SmtpSetting::FROM_ADDRESS,
        SmtpSetting::FROM_NAME,
    ];

    /**
     * @var list<string>
     */
    protected array $sortableColumns = [
        SmtpSetting::ID,
        SmtpSetting::KEY,
        SmtpSetting::HOST,
        SmtpSetting::IS_DEFAULT,
        SmtpSetting::STATUS,
        SmtpSetting::CREATED_AT_COL,
    ];

    public function __construct(SmtpSetting $model)
    {
        parent::__construct($model);
    }

    /**
     * Resolve active SMTP configuration from DB by key (or default), falling back to .env config.
     *
     * @return array<string, mixed>
     */
    public function resolveConfig(?string $key = null): array
    {
        $setting = null;

        if (isset($key) && $key !== '') {
            $setting = $this->model->newQuery()
                ->where(SmtpSetting::KEY, $key)
                ->where(SmtpSetting::STATUS, Status::ACTIVE->value)
                ->first();
        }

        if (! isset($setting)) {
            $setting = $this->model->newQuery()
                ->where(SmtpSetting::STATUS, Status::ACTIVE->value)
                ->orderByDesc(SmtpSetting::IS_DEFAULT)
                ->orderBy(SmtpSetting::ID)
                ->first();
        }

        if (isset($setting)) {
            return [
                'source' => 'database',
                'smtp_setting_id' => $setting->id,
                'key' => $setting->key,
                'mailer' => $setting->mailer ?: 'smtp',
                'host' => $setting->host,
                'port' => (int) $setting->port,
                'username' => $setting->username,
                'password' => $setting->password,
                'encryption' => $setting->encryption,
                'from_address' => $setting->from_address,
                'from_name' => $setting->from_name,
                'reply_to_address' => $setting->reply_to_address,
                'reply_to_name' => $setting->reply_to_name,
            ];
        }

        $envSmtp = (array) config('mail.mailers.smtp', []);

        return [
            'source' => 'env',
            'smtp_setting_id' => null,
            'key' => 'env_default',
            'mailer' => (string) config('mail.default', 'smtp'),
            'host' => $envSmtp['host'] ?? null,
            'port' => isset($envSmtp['port']) ? (int) $envSmtp['port'] : 587,
            'username' => $envSmtp['username'] ?? null,
            'password' => $envSmtp['password'] ?? null,
            'encryption' => $envSmtp['scheme'] ?? ($envSmtp['encryption'] ?? null),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'reply_to_address' => null,
            'reply_to_name' => null,
        ];
    }

    /**
     * Queue an email in email_logs (processed by cron) or send immediately if `send_now` is true.
     *
     * @param  array<string, mixed>  $payload
     */
    public function queueMail(array $payload): EmailLog
    {
        $smtpKey = isset($payload['smtp_key']) ? (string) $payload['smtp_key'] : null;
        $config = $this->resolveConfig($smtpKey);
        $trackingId = Str::uuid()->toString();

        $to = $this->normalizeEmails($payload['to'] ?? []);
        $cc = $this->normalizeEmails($payload['cc'] ?? []);
        $bcc = $this->normalizeEmails($payload['bcc'] ?? []);
        $subject = (string) ($payload['subject'] ?? 'Notification');

        $viewName = isset($payload['view']) ? (string) $payload['view'] : null;
        $viewData = isset($payload['view_data']) && is_array($payload['view_data']) ? $payload['view_data'] : [];
        $html = isset($payload['html']) ? (string) $payload['html'] : null;

        if (! isset($html) && isset($viewName)) {
            $html = view($viewName, array_merge($viewData, [
                'subject' => $subject,
                'smtpSource' => $config['source'],
                'smtpKey' => $config['key'],
            ]))->render();
        }

        $htmlWithTracker = $this->injectTrackingPixel((string) ($html ?? ''), $trackingId);

        /** @var EmailLog $emailLog */
        $emailLog = EmailLog::create([
            EmailLog::TRACKING_ID => $trackingId,
            EmailLog::SMTP_SETTING_ID => $config['smtp_setting_id'],
            EmailLog::SMTP_KEY => $config['key'],
            EmailLog::TO_EMAILS => $to,
            EmailLog::CC_EMAILS => $cc !== [] ? $cc : null,
            EmailLog::BCC_EMAILS => $bcc !== [] ? $bcc : null,
            EmailLog::SUBJECT => $subject,
            EmailLog::BODY_HTML => $htmlWithTracker,
            EmailLog::VIEW_NAME => $viewName,
            EmailLog::VIEW_DATA => $viewData !== [] ? $viewData : null,
            EmailLog::ATTACHMENTS => isset($payload['attachments']) && is_array($payload['attachments']) ? $payload['attachments'] : null,
            EmailLog::MAIL_STATUS => EmailLog::STATUS_PENDING,
            EmailLog::QUEUED_AT => now(),
            EmailLog::METADATA => isset($payload['metadata']) && is_array($payload['metadata']) ? $payload['metadata'] : null,
        ]);

        if (! empty($payload['send_now'])) {
            $this->deliverEmailLog($emailLog, $config);
            $emailLog->refresh();
        }

        return $emailLog;
    }

    /**
     * Send a test email using the test-mail Blade view (queued by default, or immediate with send_now=true).
     *
     * @param  Request|array<string, mixed>|null  $request
     */
    public function sendTestMail(Request|array|null $request = null): EmailLog
    {
        $data = $this->resolveInput($request);
        $smtpKey = isset($data['smtp_key']) ? (string) $data['smtp_key'] : null;
        $config = $this->resolveConfig($smtpKey);

        return $this->queueMail([
            'to' => $data['to'],
            'cc' => $data['cc'] ?? [],
            'bcc' => $data['bcc'] ?? [],
            'subject' => $data['subject'] ?? 'SMTP Test Email - '.config('app.name'),
            'view' => 'emails.test-mail',
            'view_data' => [
                'appName' => config('app.name'),
                'bodyMessage' => $data['message'] ?? 'Your SMTP configuration is working properly.',
                'smtpSource' => $config['source'],
                'smtpKey' => $config['key'],
                'environment' => app()->environment(),
                'sentAt' => formatDisplayDateTime(now()),
            ],
            'smtp_key' => $smtpKey,
            'send_now' => (bool) ($data['send_now'] ?? false),
            'metadata' => ['type' => 'test_mail'],
        ]);
    }

    /**
     * Process a batch of pending emails from email_logs (invoked by cron job).
     *
     * @return array{processed: int, sent: int, failed: int}
     */
    public function processPendingBatch(int $batchSize = 25): array
    {
        $pendingIds = DB::transaction(function () use ($batchSize): array {
            $logs = EmailLog::query()
                ->where(EmailLog::MAIL_STATUS, EmailLog::STATUS_PENDING)
                ->orderBy(EmailLog::ID)
                ->limit($batchSize)
                ->lockForUpdate()
                ->get(['id']);

            if ($logs->isEmpty()) {
                return [];
            }

            $ids = $logs->pluck('id')->all();

            EmailLog::query()
                ->whereIn(EmailLog::ID, $ids)
                ->update([EmailLog::MAIL_STATUS => EmailLog::STATUS_PROCESSING]);

            return $ids;
        });

        $sent = 0;
        $failed = 0;
        $logs = EmailLog::query()->whereIn(EmailLog::ID, $pendingIds)->get();
        $configCache = [];

        foreach ($logs as $log) {
            $cacheKey = $log->smtp_key !== 'env_default' ? (string) $log->smtp_key : '__default__';
            if (! isset($configCache[$cacheKey])) {
                $configCache[$cacheKey] = $this->resolveConfig($cacheKey === '__default__' ? null : $cacheKey);
            }

            if ($this->deliverEmailLog($log, $configCache[$cacheKey])) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'processed' => count($pendingIds),
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    /**
     * Deliver a single EmailLog record using runtime SMTP or fallback mailer.
     *
     * @param  array<string, mixed>  $config
     */
    public function deliverEmailLog(EmailLog $log, ?array $config = null): bool
    {
        $config ??= $this->resolveConfig($log->smtp_key !== 'env_default' ? $log->smtp_key : null);

        try {
            $mailerName = $this->configureRuntimeMailer($config);

            $mailable = new DynamicMail(
                subject: $log->subject,
                html: (string) $log->body_html,
                fromEmail: $config['from_address'] ?? null,
                fromDisplayName: $config['from_name'] ?? null,
                replyToEmail: $config['reply_to_address'] ?? null,
                replyToDisplayName: $config['reply_to_name'] ?? null,
                attachments: $log->attachments ?? [],
            );

            $pendingMail = Mail::mailer($mailerName)->to($log->to_emails);

            if (! empty($log->cc_emails)) {
                $pendingMail->cc($log->cc_emails);
            }

            if (! empty($log->bcc_emails)) {
                $pendingMail->bcc($log->bcc_emails);
            }

            $pendingMail->send($mailable);

            $log->forceFill([
                EmailLog::MAIL_STATUS => EmailLog::STATUS_SENT,
                EmailLog::ATTEMPTS => ((int) $log->attempts) + 1,
                EmailLog::SENT_AT => now(),
                EmailLog::ERROR_MESSAGE => null,
            ])->saveQuietly();

            return true;
        } catch (Throwable $e) {
            Log::error('Email delivery failed.', [
                'email_log_id' => $log->id,
                'tracking_id' => $log->tracking_id,
                'error' => $e->getMessage(),
            ]);

            $log->forceFill([
                EmailLog::MAIL_STATUS => EmailLog::STATUS_FAILED,
                EmailLog::ATTEMPTS => ((int) $log->attempts) + 1,
                EmailLog::ERROR_MESSAGE => $e->getMessage(),
            ])->saveQuietly();

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeCreate(array $data): array
    {
        if (! empty($data[SmtpSetting::IS_DEFAULT])) {
            $this->model->newQuery()->update([SmtpSetting::IS_DEFAULT => false]);
        }

        if (! isset($data[SmtpSetting::STATUS])) {
            $data[SmtpSetting::STATUS] = Status::ACTIVE->value;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeUpdate(Model $existing, array $data): array
    {
        if (! empty($data[SmtpSetting::IS_DEFAULT])) {
            $this->model->newQuery()
                ->where(SmtpSetting::ID, '!=', $existing->getKey())
                ->update([SmtpSetting::IS_DEFAULT => false]);
        }

        if (empty($data[SmtpSetting::PASSWORD])) {
            unset($data[SmtpSetting::PASSWORD]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['is_default']) && $filters['is_default'] !== '') {
            $query->where(SmtpSetting::IS_DEFAULT, filter_var($filters['is_default'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function configureRuntimeMailer(array $config): string
    {
        $mailer = (string) ($config['mailer'] ?? 'smtp');

        if ($mailer !== 'smtp') {
            return $mailer;
        }

        if (isset($config['source']) && $config['source'] === 'env' && app()->runningUnitTests()) {
            return (string) config('mail.default', 'array');
        }

        $mailerName = 'dynamic_smtp';
        Config::set("mail.mailers.{$mailerName}", [
            'transport' => 'smtp',
            'host' => $config['host'] ?? '127.0.0.1',
            'port' => (int) ($config['port'] ?? 587),
            'encryption' => $config['encryption'] ?? null,
            'username' => $config['username'] ?? null,
            'password' => $config['password'] ?? null,
            'timeout' => null,
        ]);

        Mail::purge($mailerName);

        return $mailerName;
    }

    /**
     * @return list<string>
     */
    private function normalizeEmails(mixed $emails): array
    {
        if (is_string($emails)) {
            $emails = array_filter(array_map('trim', explode(',', $emails)));
        }

        if (! is_array($emails)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $emails)));
    }

    private function injectTrackingPixel(string $html, string $trackingId): string
    {
        $trackUrl = url("/api/mail/track/{$trackingId}.png");
        $pixel = '<img src="'.e($trackUrl).'" alt="" width="1" height="1" style="display:none;" />';

        if (stripos($html, '</body>') !== false) {
            return str_ireplace('</body>', $pixel.'</body>', $html);
        }

        return $html.$pixel;
    }
}
