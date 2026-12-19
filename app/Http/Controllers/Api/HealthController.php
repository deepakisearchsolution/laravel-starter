<?php

namespace App\Http\Controllers\Api;

use App\Services\HealthService;
use Illuminate\Http\JsonResponse;

class HealthController extends BaseController
{
    private HealthService $healthService;

    public function __construct(HealthService $healthService)
    {
        $this->healthService = $healthService;
    }

    public function __invoke(): JsonResponse
    {
        $result = $this->healthService->check();

        if (! $result['healthy']) {
            return apiErrorResponse(
                __('messages.common.health_degraded'),
                503,
                $result['report']
            );
        }

        return apiSuccessResponse(
            $result['report'],
            __('messages.common.health_ok')
        );
    }
}
