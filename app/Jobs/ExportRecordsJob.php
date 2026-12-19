<?php

namespace App\Jobs;

use App\Services\BaseService;
use App\Services\SmtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExportRecordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 0;

    /**
     * @param  class-string<BaseService>  $serviceClass
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public string $serviceClass,
        public array $filters = [],
        public ?string $title = null,
        public ?string $notifyEmail = null
    ) {}

    public function handle(SmtpService $smtpService): void
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(0);

        /** @var BaseService $service */
        $service = app($this->serviceClass);
        $result = $service->generateExportFile($this->filters, $this->title);

        Log::info('Queued export completed.', $result);

        if ($this->notifyEmail !== null && $this->notifyEmail !== '') {
            $smtpService->queueMail([
                'to' => [$this->notifyEmail],
                'subject' => '['.config('app.name').'] Your Export is Ready',
                'html' => '<p>Your requested export file is ready.</p><p><a href="'.e((string) $result['url']).'">Download Export File</a></p>',
                'send_now' => true,
                'metadata' => ['type' => 'export_ready', 'path' => $result['path']],
            ]);
        }
    }
}
