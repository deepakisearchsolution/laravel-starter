<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class DateHelper
{
    public const DATE_FORMAT = 'Y-m-d';

    public const TIME_FORMAT = 'H:i:s';

    public const DATETIME_FORMAT = 'Y-m-d H:i:s';

    public const DISPLAY_DATE_FORMAT = 'd M Y';

    public const DISPLAY_DATETIME_FORMAT = 'd M Y, h:i A';

    /**
     * Format a date/datetime using a named type so the entire project shares one central format switch.
     */
    public static function format(mixed $date, string $type = 'datetime'): ?string
    {
        if (empty($date)) {
            return null;
        }

        $carbon = self::toCarbon($date);

        return match ($type) {
            'date' => $carbon->format(self::DATE_FORMAT),
            'time' => $carbon->format(self::TIME_FORMAT),
            'datetime' => $carbon->format(self::DATETIME_FORMAT),
            'display_date' => $carbon->format(self::DISPLAY_DATE_FORMAT),
            'display', 'display_datetime' => $carbon->format(self::DISPLAY_DATETIME_FORMAT),
            'iso' => $carbon->toIso8601String(),
            'human' => $carbon->diffForHumans(),
            default => $carbon->format($type),
        };
    }

    public static function formatDate(mixed $date, string $format = self::DATE_FORMAT): ?string
    {
        return self::format($date, $format === self::DATE_FORMAT ? 'date' : $format);
    }

    public static function formatDateTime(mixed $date, string $format = self::DATETIME_FORMAT): ?string
    {
        return self::format($date, $format === self::DATETIME_FORMAT ? 'datetime' : $format);
    }

    public static function formatForDisplay(mixed $date, string $format = self::DISPLAY_DATETIME_FORMAT): ?string
    {
        return self::format($date, $format === self::DISPLAY_DATETIME_FORMAT ? 'display' : $format);
    }

    private static function toCarbon(mixed $date): CarbonInterface
    {
        if ($date instanceof CarbonInterface) {
            return $date;
        }

        return Carbon::parse((string) $date);
    }
}
