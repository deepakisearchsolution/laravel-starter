<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Smtp\StoreSmtpSettingRequest;
use App\Http\Requests\Api\Smtp\TestMailRequest;
use App\Http\Requests\Api\Smtp\UpdateSmtpSettingRequest;
use App\Http\Requests\Api\User\UserTableRequest;
use App\Http\Resources\EmailLogResource;
use App\Http\Resources\SmtpSettingResource;
use App\Services\SmtpService;
use Illuminate\Http\JsonResponse;

class SmtpSettingController extends BaseController
{
    private SmtpService $smtpService;

    public function __construct(SmtpService $smtpService)
    {
        $this->smtpService = $smtpService;
    }

    public function list(UserTableRequest $request): JsonResponse
    {
        $data = SmtpSettingResource::listCollection($this->smtpService->list());

        return apiListResponse($data, __('messages.smtp.list_fetched'));
    }

    public function dropdown(): JsonResponse
    {
        $data = SmtpSettingResource::dropdownCollection($this->smtpService->dropdown());

        return apiSuccessResponse($data, __('messages.smtp.dropdown_fetched'));
    }

    public function show(int $smtpSetting): JsonResponse
    {
        $data = new SmtpSettingResource($this->smtpService->findById($smtpSetting));

        return apiSuccessResponse($data, __('messages.smtp.fetched'));
    }

    public function store(StoreSmtpSettingRequest $request): JsonResponse
    {
        $data = new SmtpSettingResource($this->smtpService->create($request));

        return apiSuccessResponse($data, __('messages.smtp.created'), 201);
    }

    public function update(UpdateSmtpSettingRequest $request, int $smtpSetting): JsonResponse
    {
        $data = new SmtpSettingResource($this->smtpService->update($smtpSetting, $request));

        return apiSuccessResponse($data, __('messages.smtp.updated'));
    }

    public function destroy(int $smtpSetting): JsonResponse
    {
        $this->smtpService->delete($smtpSetting);

        return apiSuccessResponse(null, __('messages.smtp.deleted'));
    }

    public function sendTestMail(TestMailRequest $request): JsonResponse
    {
        $emailLog = $this->smtpService->sendTestMail($request);
        $data = new EmailLogResource($emailLog);

        $message = $request->boolean('send_now')
            ? __('messages.smtp.test_sent')
            : __('messages.smtp.test_queued');

        return apiSuccessResponse($data, $message);
    }
}
