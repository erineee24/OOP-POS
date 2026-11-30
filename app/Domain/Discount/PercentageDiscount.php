<?php

namespace App\Domain\Discount;

use App\Exceptions\InvalidDiscountException;

class PercentageDiscount extends Discount
{
    /** Store policy: no percentage discount above this. */
    public const MAX_PERCENT = 50.0;

    public function type(): string
    {
        return 'percent';
    }

    public function label(): string
    {
        return rtrim(rtrim(number_format($this->value, 2), '0'), '.') . '% OFF';
    }

    protected function assertValueIsValid(): void
    {
        if ($this->value <= 0 || $this->value > self::MAX_PERCENT) {
            throw new InvalidDiscountException('PERCENT DISCOUNT MUST BE MORE THAN 0 AND AT MOST ' . (int) self::MAX_PERCENT . '%');
        }
    }

    protected function rawAmount(float $subtotal): float
    {
        return $subtotal * ($this->value / 100);
    }
}
