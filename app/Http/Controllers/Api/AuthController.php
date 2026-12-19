<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Http\Requests\Api\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends BaseController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->userService->register($request);

        $data = [
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => $result['token_type'],
        ];

        return apiSuccessResponse($data, __('messages.auth.registered'), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->userService->attemptLogin($request);

        if ($result === null) {
            return apiErrorResponse(__('messages.auth.invalid_credentials'), 401);
        }

        $data = [
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => $result['token_type'],
        ];

        return apiSuccessResponse($data, __('messages.auth.logged_in'));
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->userService->forgotPassword($request);

        return apiSuccessResponse(null, __('messages.auth.reset_code_sent'));
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->userService->resetPassword($request);

        if (! $result['ok']) {
            return apiErrorResponse($result['message'], 400);
        }

        return apiSuccessResponse(null, $result['message']);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->userService->changePassword($request->user(), $request);

        if (! $result['ok']) {
            return apiErrorResponse($result['message'], 400);
        }

        return apiSuccessResponse(null, $result['message']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->userService->profile($request->user());

        $data = [
            'user' => new UserResource($user),
        ];

        return apiSuccessResponse($data, __('messages.auth.profile_fetched'));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->userService->logout($request->user());

        return apiSuccessResponse(null, __('messages.auth.logged_out'));
    }
}
