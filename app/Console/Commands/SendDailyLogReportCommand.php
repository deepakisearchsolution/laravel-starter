<?php

namespace App\Console\Commands;

use App\Enums\Status;
use App\Enums\UserType;
use App\Models\User;
use App\Services\SmtpService;
use Illuminate\Console\Command;

class SendDailyLogReportCommand extends Command
{
    protected $signature = 'log:send-daily {--date= : Date in Y-m-d format (defaults to today)}';

    protected $description = 'Send the daily log file to active Super Admin emails if a log file exists for that day';

    public function handle(SmtpService $smtpService): int
    {
        $date = (string) ($this->option('date') ?: now()->format('Y-m-d'));
        $fileName = "laravel-{$date}.log";
        $logPath = storage_path("logs/{$fileName}");

        if (! is_file($logPath) || filesize($logPath) === 0) {
            $this->info("No log file created for {$date}. Skipping email.");

            return self::SUCCESS;
        }

        $recipients = User::query()
            ->where(User::TYPE, UserType::SUPER_ADMIN->value)
            ->where(User::STATUS, Status::ACTIVE->value)
            ->pluck(User::EMAIL)
            ->filter()
            ->values()
            ->all();

        if ($recipients === []) {
            $this->warn('No active Super Admin email found. Skipping daily log email.');

            return self::SUCCESS;
        }

        $content = (string) file_get_contents($logPath);
        $errorCount = preg_match_all('/\.ERROR:/i', $content) ?: 0;
        $warningCount = preg_match_all('/\.WARNING:/i', $content) ?: 0;
        $fileSizeKb = round((float) filesize($logPath) / 1024, 2);

        $smtpService->queueMail([
            'to' => $recipients,
            'subject' => '['.config('app.name')."] Daily Log Report - {$date}",
            'view' => 'emails.daily-log-report',
            'view_data' => [
                'appName' => config('app.name'),
                'logDate' => $date,
                'timezone' => config('app.timezone'),
                'fileName' => $fileName,
                'fileSizeKb' => $fileSizeKb,
                'errorCount' => $errorCount,
                'warningCount' => $warningCount,
                'environment' => app()->environment(),
            ],
            'attachments' => [$logPath],
            'send_now' => true,
            'metadata' => ['type' => 'daily_log_report', 'date' => $date],
        ]);

        $this->info("Daily log report ({$fileName}) sent to: ".implode(', ', $recipients));

        return self::SUCCESS;
    }
}
