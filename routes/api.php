<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandingSettingController;
use App\Http\Controllers\Api\EmailLogController;
use App\Http\Controllers\Api\LoginHistoryController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\SmtpSettingController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::middleware('throttle:auth')->group(function (): void {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login', [AuthController::class, 'login']);
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::prefix('users')->group(function (): void {
            Route::get('/list', [UserController::class, 'list'])->middleware('permission:users.view');
            Route::get('/dropdown', [UserController::class, 'dropdown']);
            Route::get('/export', [UserController::class, 'export'])->middleware('permission:users.export');
            Route::get('/{user}', [UserController::class, 'show'])->middleware('permission:users.view');
            Route::post('/', [UserController::class, 'store'])->middleware('permission:users.create');
            Route::match(['put', 'patch', 'post'], '/{user}', [UserController::class, 'update'])->middleware('permission:users.update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete');
            Route::post('/{user}/restore', [UserController::class, 'restore'])->middleware('permission:users.delete');
        });

        Route::prefix('rbac')->group(function (): void {
            Route::get('/roles', [RolePermissionController::class, 'roles'])->middleware('permission:roles.view');
            Route::get('/roles/dropdown', [RolePermissionController::class, 'rolesDropdown']);
            Route::post('/roles', [RolePermissionController::class, 'createRole'])->middleware('permission:roles.create');
            Route::put('/roles/{role}/permissions', [RolePermissionController::class, 'syncRolePermissions'])->middleware('permission:roles.update');
            Route::get('/permissions', [RolePermissionController::class, 'permissions'])->middleware('permission:permissions.view');
            Route::put('/users/{user}/roles', [RolePermissionController::class, 'syncUserRoles'])->middleware('permission:roles.update');
        });

        Route::prefix('login-histories')->group(function (): void {
            Route::get('/my', [LoginHistoryController::class, 'myHistory']);
            Route::get('/list', [LoginHistoryController::class, 'list'])->middleware('permission:login_histories.view');
            Route::get('/export', [LoginHistoryController::class, 'export'])->middleware('permission:login_histories.export');
            Route::get('/{loginHistory}', [LoginHistoryController::class, 'show'])->middleware('permission:login_histories.view');
            Route::delete('/{loginHistory}', [LoginHistoryController::class, 'destroy'])->middleware('permission:login_histories.delete');
        });

        Route::prefix('smtp-settings')->group(function (): void {
            Route::get('/list', [SmtpSettingController::class, 'list'])->middleware('permission:smtp_settings.view');
            Route::get('/dropdown', [SmtpSettingController::class, 'dropdown']);
            Route::post('/test', [SmtpSettingController::class, 'sendTestMail'])->middleware('permission:smtp_settings.test');
            Route::get('/{smtpSetting}', [SmtpSettingController::class, 'show'])->middleware('permission:smtp_settings.view');
            Route::post('/', [SmtpSettingController::class, 'store'])->middleware('permission:smtp_settings.create');
            Route::match(['put', 'patch'], '/{smtpSetting}', [SmtpSettingController::class, 'update'])->middleware('permission:smtp_settings.update');
            Route::delete('/{smtpSetting}', [SmtpSettingController::class, 'destroy'])->middleware('permission:smtp_settings.delete');
        });

        Route::prefix('email-logs')->group(function (): void {
            Route::get('/list', [EmailLogController::class, 'list'])->middleware('permission:email_logs.view');
            Route::get('/export', [EmailLogController::class, 'export'])->middleware('permission:email_logs.export');
            Route::get('/{emailLog}', [EmailLogController::class, 'show'])->middleware('permission:email_logs.view');
            Route::delete('/{emailLog}', [EmailLogController::class, 'destroy'])->middleware('permission:email_logs.delete');
        });

        Route::prefix('branding')->group(function (): void {
            Route::get('/', [BrandingSettingController::class, 'show'])->middleware('permission:branding_settings.view');
            Route::match(['post', 'put', 'patch'], '/', [BrandingSettingController::class, 'update'])->middleware('permission:branding_settings.update');
        });
    });
});
