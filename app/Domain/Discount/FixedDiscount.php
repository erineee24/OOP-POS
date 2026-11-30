<?php

namespace App\Domain\Discount;

use App\Exceptions\InvalidDiscountException;
use App\Support\Money;

class FixedDiscount extends Discount
{
    public function type(): string
    {
        return 'fixed';
    }

    public function label(): string
    {
        return Money::format($this->value) . ' OFF';
    }

    protected function assertValueIsValid(): void
    {
        if ($this->value <= 0) {
            throw new InvalidDiscountException('FIXED DISCOUNT MUST BE MORE THAN ZERO');
        }
    }

    public function assertApplicableTo(float $subtotal): void
    {
        if (Money::cents($this->value) > Money::cents($subtotal)) {
            throw new InvalidDiscountException('DISCOUNT ' . Money::format($this->value) . ' EXCEEDS SUBTOTAL ' . Money::format($subtotal));
        }
    }

    protected function rawAmount(float $subtotal): float
    {
        return $this->value;
    }
}
