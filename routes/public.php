<?php

use App\Http\Controllers\Api\BrandingSettingController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MailTrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public / Frontend API Routes
|--------------------------------------------------------------------------
| Routes in this file are loaded under the /api prefix without auth:sanctum.
*/

Route::get('/health', HealthController::class);
Route::get('/mail/track/{trackingId}.png', [MailTrackingController::class, 'pixel']);
Route::get('/public/branding', [BrandingSettingController::class, 'publicShow']);
