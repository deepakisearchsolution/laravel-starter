<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Branding\UpdateBrandingSettingRequest;
use App\Http\Resources\BrandingSettingResource;
use App\Services\BrandingSettingService;
use Illuminate\Http\JsonResponse;

class BrandingSettingController extends BaseController
{
    private BrandingSettingService $brandingService;

    public function __construct(BrandingSettingService $brandingService)
    {
        $this->brandingService = $brandingService;
    }

    /**
     * Public endpoint to fetch active Website Logo & Favicons without login.
     */
    public function publicShow(): JsonResponse
    {
        $data = BrandingSettingResource::publicResource($this->brandingService->getPublicBranding());

        return apiSuccessResponse($data, __('messages.branding.fetched'));
    }

    /**
     * Admin endpoint to view branding settings.
     */
    public function show(): JsonResponse
    {
        $data = new BrandingSettingResource($this->brandingService->getPublicBranding());

        return apiSuccessResponse($data, __('messages.branding.fetched'));
    }

    /**
     * Admin endpoint to upload/update Logo & Favicons.
     */
    public function update(UpdateBrandingSettingRequest $request): JsonResponse
    {
        $data = new BrandingSettingResource($this->brandingService->saveBranding($request));

        return apiSuccessResponse($data, __('messages.branding.updated'));
    }
}
