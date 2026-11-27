<?php

namespace App\Support;

final class Time
{
    /**
     * Convert a database time value to minutes after midnight.
     */
    public static function toMinutes(?string $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        [$hours, $minutes] = array_pad(explode(':', $value), 3, '0');

        return ((int) $hours * 60) + (int) $minutes;
    }

    /**
     * Convert minutes after midnight to a database time value.
     */
    public static function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Present a time value as 9:00 AM.
     */
    public static function display(?string $value): string
    {
        $minutes = self::toMinutes($value);

        return sprintf(
            '%d:%02d %s',
            intdiv($minutes, 60) % 12 === 0 ? 12 : intdiv($minutes, 60) % 12,
            $minutes % 60,
            intdiv($minutes, 60) >= 12 ? 'PM' : 'AM',
        );
    }
}
