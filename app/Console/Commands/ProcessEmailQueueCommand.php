<?php

namespace App\Console\Commands;

use App\Services\SmtpService;
use Illuminate\Console\Command;

class ProcessEmailQueueCommand extends Command
{
    protected $signature = 'mail:process-queue {--limit=25 : Maximum pending emails to process per run}';

    protected $description = 'Send pending queued emails from email_logs using active DB or .env SMTP settings';

    public function handle(SmtpService $smtpService): int
    {
        $limit = max((int) $this->option('limit'), 1);
        $result = $smtpService->processPendingBatch($limit);

        $this->info("Processed: {$result['processed']} | Sent: {$result['sent']} | Failed: {$result['failed']}");

        return self::SUCCESS;
    }
}
