<?php

namespace App\Support;

use Carbon\Carbon;

class DateFormat
{
    public const TIMEZONE = 'Asia/Kolkata';

    public const LOCALE = 'en_IN';

    /** Display format for date-only values across the portal. */
    public const DATE = 'd-m-Y';

    /** Display format for date-time values across the portal. */
    public const DATE_TIME = 'd-m-Y, h:i:s a T';

    /** Value format stored/submitted by date inputs (HTML / backend). */
    public const INPUT_DATE = 'Y-m-d';

    /** DD-MM-YYYY in IST — for date-only fields */
    public static function date(mixed $value, string $fallback = '—'): string
    {
        $date = self::parse($value);
        if (! $date) {
            return $fallback;
        }

        return $date->timezone(self::TIMEZONE)->format(self::DATE);
    }

    /** DD-MM-YYYY, hh:mm:ss am/pm IST — for timestamps */
    public static function dateTime(mixed $value, string $fallback = '—'): string
    {
        $date = self::parse($value);
        if (! $date) {
            return $fallback;
        }

        return $date->timezone(self::TIMEZONE)->format(self::DATE_TIME);
    }

    /** YYYY-MM-DD for HTML date inputs / form values */
    public static function inputDate(mixed $value): string
    {
        $date = self::parse($value);
        if (! $date) {
            return '';
        }

        return $date->timezone(self::TIMEZONE)->format(self::INPUT_DATE);
    }

    private static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($value instanceof Carbon) {
                return $value->copy();
            }

            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
