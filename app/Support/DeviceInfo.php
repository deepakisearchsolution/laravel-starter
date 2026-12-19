<?php

namespace App\Support;

use Illuminate\Http\Request;

class DeviceInfo
{
    /**
     * Extract client IP, device, browser, platform, and location headers from the request.
     *
     * @return array<string, string|null>
     */
    public static function fromRequest(?Request $request = null): array
    {
        $request ??= request();

        $userAgent = (string) ($request->userAgent() ?? '');
        $country = $request->header('CF-IPCountry') ?? $request->header('X-Country');
        $city = $request->header('X-City');
        $location = trim(implode(', ', array_filter([$city, $country])));

        return [
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent !== '' ? $userAgent : null,
            'device_name' => $request->input('device_name') ?: null,
            'device_type' => self::detectDeviceType($userAgent),
            'browser' => self::detectBrowser($userAgent),
            'platform' => self::detectPlatform($userAgent),
            'country' => $country ?: null,
            'city' => $city ?: null,
            'location' => $location !== '' ? $location : null,
        ];
    }

    private static function detectDeviceType(string $ua): string
    {
        $lower = strtolower($ua);

        if ($lower === '' || str_contains($lower, 'postman') || str_contains($lower, 'curl') || str_contains($lower, 'symfony')) {
            return 'api';
        }
        if (str_contains($lower, 'bot') || str_contains($lower, 'crawler') || str_contains($lower, 'spider')) {
            return 'bot';
        }
        if (str_contains($lower, 'ipad') || str_contains($lower, 'tablet')) {
            return 'tablet';
        }
        if (str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    private static function detectBrowser(string $ua): ?string
    {
        if ($ua === '') {
            return null;
        }

        $browsers = [
            'Edg' => 'Edge',
            'OPR' => 'Opera',
            'Chrome' => 'Chrome',
            'Firefox' => 'Firefox',
            'Safari' => 'Safari',
            'PostmanRuntime' => 'Postman',
            'curl' => 'cURL',
        ];

        foreach ($browsers as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                return $name;
            }
        }

        return 'Other';
    }

    private static function detectPlatform(string $ua): ?string
    {
        if ($ua === '') {
            return null;
        }

        $platforms = [
            'Windows' => 'Windows',
            'Android' => 'Android',
            'iPhone' => 'iOS',
            'iPad' => 'iOS',
            'Macintosh' => 'macOS',
            'Linux' => 'Linux',
        ];

        foreach ($platforms as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                return $name;
            }
        }

        return 'Other';
    }
}
