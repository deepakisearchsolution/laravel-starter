<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\User\StoreUserRequest;
use App\Http\Requests\Api\User\UpdateUserRequest;
use App\Http\Requests\Api\User\UserExportRequest;
use App\Http\Requests\Api\User\UserTableRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UserController extends BaseController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function list(UserTableRequest $request): JsonResponse
    {
        $data = UserResource::listCollection($this->userService->list());

        return apiListResponse($data, __('messages.users.list_fetched'));
    }

    public function dropdown(): JsonResponse
    {
        $data = UserResource::dropdownCollection($this->userService->dropdown());

        return apiSuccessResponse($data, __('messages.users.dropdown_fetched'));
    }

    public function show(int $user): JsonResponse
    {
        $data = new UserResource($this->userService->findById($user));

        return apiSuccessResponse($data, __('messages.users.fetched'));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = new UserResource($this->userService->create($request));

        return apiSuccessResponse($data, __('messages.users.created'), 201);
    }

    public function update(UpdateUserRequest $request, int $user): JsonResponse
    {
        $data = new UserResource($this->userService->update($user, $request));

        return apiSuccessResponse($data, __('messages.users.updated'));
    }

    public function destroy(int $user): JsonResponse
    {
        $this->userService->delete($user);

        return apiSuccessResponse(null, __('messages.users.deleted'));
    }

    public function restore(int $user): JsonResponse
    {
        $data = new UserResource($this->userService->restore($user));

        return apiSuccessResponse($data, __('messages.users.restored'));
    }

    public function export(UserExportRequest $request): Response
    {
        return $this->userService->export('Users Report');
    }
}
