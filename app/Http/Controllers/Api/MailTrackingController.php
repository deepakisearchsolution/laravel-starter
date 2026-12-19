<?php

namespace App\Http\Controllers\Api;

use App\Services\EmailLogService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MailTrackingController extends BaseController
{
    private EmailLogService $emailLogService;

    public function __construct(EmailLogService $emailLogService)
    {
        $this->emailLogService = $emailLogService;
    }

    /**
     * Record open event and return a 1x1 transparent PNG tracking pixel.
     */
    public function pixel(Request $request, string $trackingId): Response
    {
        $this->emailLogService->markOpened($trackingId, $request->ip());

        $transparentPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
        );

        return response($transparentPng, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
