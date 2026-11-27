<?php

namespace App\Support;

final class Phone
{
    /**
     * Normalise a Philippine mobile number to a local 11-digit format (09XXXXXXXXX).
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            return '0'.$digits;
        }

        return $digits;
    }

    /**
     * Determine whether a normalised number is a valid PH mobile number.
     */
    public static function isValid(?string $value): bool
    {
        return $value !== null && preg_match('/^09[0-9]{9}$/', $value) === 1;
    }

    /**
     * Present a normalised number as 0917 123 4567.
     */
    public static function format(?string $value): ?string
    {
        $value = self::normalize($value);

        if (! self::isValid($value)) {
            return $value;
        }

        return sprintf('%s %s %s', substr($value, 0, 4), substr($value, 4, 3), substr($value, 7, 4));
    }
}
