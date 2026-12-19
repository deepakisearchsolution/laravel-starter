<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginHistory\LoginHistoryExportRequest;
use App\Http\Requests\Api\LoginHistory\LoginHistoryTableRequest;
use App\Http\Resources\LoginHistoryResource;
use App\Services\LoginHistoryService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LoginHistoryController extends BaseController
{
    private LoginHistoryService $loginHistoryService;

    public function __construct(LoginHistoryService $loginHistoryService)
    {
        $this->loginHistoryService = $loginHistoryService;
    }

    public function myHistory(LoginHistoryTableRequest $request): JsonResponse
    {
        $data = LoginHistoryResource::listCollection($this->loginHistoryService->myHistory($request->user()));

        return apiListResponse($data, __('messages.login_histories.list_fetched'));
    }

    public function list(LoginHistoryTableRequest $request): JsonResponse
    {
        $data = LoginHistoryResource::listCollection($this->loginHistoryService->list());

        return apiListResponse($data, __('messages.login_histories.list_fetched'));
    }

    public function show(int $loginHistory): JsonResponse
    {
        $data = new LoginHistoryResource($this->loginHistoryService->findById($loginHistory));

        return apiSuccessResponse($data, __('messages.login_histories.fetched'));
    }

    public function destroy(int $loginHistory): JsonResponse
    {
        $this->loginHistoryService->delete($loginHistory);

        return apiSuccessResponse(null, __('messages.login_histories.deleted'));
    }

    public function export(LoginHistoryExportRequest $request): Response
    {
        return $this->loginHistoryService->export('Login History Report');
    }
}
