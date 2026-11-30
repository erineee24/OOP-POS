<?php

namespace App\Domain\Discount;

use App\Exceptions\InvalidDiscountException;

/** Builds the right Discount subclass from a type code (used by the form and by the session). */
final class DiscountFactory
{
    public static function make(string $type, float $value): Discount
    {
        return match ($type) {
            'percent' => new PercentageDiscount($value),
            'fixed' => new FixedDiscount($value),
            default => throw new InvalidDiscountException('UNKNOWN DISCOUNT TYPE'),
        };
    }
}
