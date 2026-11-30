<?php

namespace App\Support;

/** Small money helpers so every class rounds and compares pesos the same way. */
final class Money
{
    public static function round(float $amount): float
    {
        return round($amount, 2);
    }

    /** Whole centavos, so comparisons avoid float rounding problems. */
    public static function cents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    public static function format(float|int|string|null $amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }
}
