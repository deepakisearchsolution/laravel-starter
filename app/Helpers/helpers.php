<?php

use App\Contracts\MediaStorageInterface;
use App\Models\EmailLog;
use App\Services\BaseService;
use App\Services\SmtpService;
use App\Support\DateHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

if (! function_exists('apiSuccessResponse')) {
    function apiSuccessResponse(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message ?? __('messages.common.success'),
            'data' => $data,
        ], $status);
    }
}

if (! function_exists('apiListResponse')) {
    function apiListResponse(mixed $data, ?string $message = null): JsonResponse
    {
        $total = BaseService::$lastTotal;
        BaseService::$lastTotal = null;

        if ($total === null) {
            $collection = $data instanceof ResourceCollection ? $data->collection : $data;
            if ($collection instanceof Collection) {
                $total = $collection->count();
            }
        }

        $payload = [
            'success' => true,
            'message' => $message ?? __('messages.common.data_fetched'),
            'data' => $data,
        ];

        if ($total !== null) {
            $payload['total'] = $total;
        }

        return response()->json($payload, 200);
    }
}

if (! function_exists('apiErrorResponse')) {
    function apiErrorResponse(?string $message = null, int $status = 400, mixed $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message ?? __('messages.common.error'),
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}

if (! function_exists('uploadMedia')) {
    function uploadMedia(UploadedFile $file, string $directory = 'uploads', ?string $oldPath = null): string
    {
        return app(MediaStorageInterface::class)->upload($file, $directory, $oldPath);
    }
}

if (! function_exists('getMediaUrl')) {
    function getMediaUrl(?string $path): ?string
    {
        return app(MediaStorageInterface::class)->url($path);
    }
}

if (! function_exists('deleteMedia')) {
    function deleteMedia(?string $path): bool
    {
        return app(MediaStorageInterface::class)->delete($path);
    }
}

if (! function_exists('activeMediaDisk')) {
    function activeMediaDisk(): string
    {
        return app(MediaStorageInterface::class)->diskName();
    }
}

if (! function_exists('formatAppDate')) {
    function formatAppDate(mixed $date, string $type = 'datetime'): ?string
    {
        return DateHelper::format($date, $type);
    }
}

if (! function_exists('formatDate')) {
    function formatDate(mixed $date, string $type = 'date'): ?string
    {
        return DateHelper::format($date, $type);
    }
}

if (! function_exists('formatDateTime')) {
    function formatDateTime(mixed $date, string $type = 'datetime'): ?string
    {
        return DateHelper::format($date, $type);
    }
}

if (! function_exists('formatDisplayDateTime')) {
    function formatDisplayDateTime(mixed $date, string $type = 'display'): ?string
    {
        return DateHelper::format($date, $type);
    }
}

if (! function_exists('currentAuthId')) {
    function currentAuthId(): ?int
    {
        $id = Auth::id();

        return $id !== null ? (int) $id : null;
    }
}

if (! function_exists('sendMail')) {
    /**
     * Queue or immediately send an email using DB SMTP (or .env fallback) with tracking.
     *
     * @param  array<string, mixed>  $payload
     */
    function sendMail(array $payload): EmailLog
    {
        return app(SmtpService::class)->queueMail($payload);
    }
}
