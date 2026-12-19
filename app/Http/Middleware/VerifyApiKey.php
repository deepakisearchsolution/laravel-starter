<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/mail/track/*') || ! config('app.api_key_required', true)) {
            return $next($request);
        }

        $expectedKey = (string) config('app.api_key', '');
        $providedKey = (string) $request->header('X-API-KEY', '');

        if ($providedKey === '' && config('app.api_key_allow_query', true)) {
            $providedKey = (string) $request->query('api_key', '');
        }

        if ($expectedKey === '' || $providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return response()->json([
                'success' => false,
                'message' => __('messages.auth.invalid_api_key'),
            ], 401);
        }

        return $next($request);
    }
}
