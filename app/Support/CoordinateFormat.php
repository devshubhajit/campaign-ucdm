<?php

namespace App\Support;

class CoordinateFormat
{
    /** Always display coordinates with a dot decimal separator */
    public static function format(mixed $value, string $fallback = '—'): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        return str_replace(',', '.', (string) $value);
    }

    /** For form inputs */
    public static function input(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return str_replace(',', '.', (string) $value);
    }
}
