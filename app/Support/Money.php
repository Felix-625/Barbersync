<?php

namespace App\Support;

final class Money
{
    /**
     * Format a peso amount without unnecessary zero cents.
     */
    public static function format(int|float|string|null $value): string
    {
        $amount = (float) $value;
        $decimals = floor($amount) === $amount ? 0 : 2;

        return '₱'.number_format($amount, $decimals);
    }
}
