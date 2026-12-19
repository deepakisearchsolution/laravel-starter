<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Smtp\EmailLogExportRequest;
use App\Http\Requests\Api\Smtp\EmailLogTableRequest;
use App\Http\Resources\EmailLogResource;
use App\Services\EmailLogService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class EmailLogController extends BaseController
{
    private EmailLogService $emailLogService;

    public function __construct(EmailLogService $emailLogService)
    {
        $this->emailLogService = $emailLogService;
    }

    public function list(EmailLogTableRequest $request): JsonResponse
    {
        $data = EmailLogResource::listCollection($this->emailLogService->list());

        return apiListResponse($data, __('messages.email_logs.list_fetched'));
    }

    public function show(int $emailLog): JsonResponse
    {
        $data = new EmailLogResource($this->emailLogService->findById($emailLog));

        return apiSuccessResponse($data, __('messages.email_logs.fetched'));
    }

    public function destroy(int $emailLog): JsonResponse
    {
        $this->emailLogService->delete($emailLog);

        return apiSuccessResponse(null, __('messages.email_logs.deleted'));
    }

    public function export(EmailLogExportRequest $request): Response
    {
        return $this->emailLogService->export('Email Logs Report');
    }
}
