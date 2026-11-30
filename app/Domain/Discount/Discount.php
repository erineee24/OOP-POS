<?php

namespace App\Domain\Discount;

use App\Support\Money;

/**
 * Abstract parent of every discount rule.
 * The "template method" amountFor() is final: whatever the subclass computes,
 * a discount can never be negative and can never exceed the subtotal.
 */
abstract class Discount
{
    public function __construct(protected readonly float $value)
    {
        $this->assertValueIsValid();
    }

    /** Short code stored in the database / session: "percent" or "fixed". */
    abstract public function type(): string;

    /** Text shown to the cashier, e.g. "10% OFF". */
    abstract public function label(): string;

    /** Reject values that make no sense for this kind of discount. */
    abstract protected function assertValueIsValid(): void;

    /** The raw peso amount before the safety clamp. */
    abstract protected function rawAmount(float $subtotal): float;

    /** Hook for rules that depend on the subtotal (default: none). */
    public function assertApplicableTo(float $subtotal): void
    {
    }

    final public function amountFor(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }
        $amount = max(0.0, Money::round($this->rawAmount($subtotal)));

        return min($amount, Money::round($subtotal));
    }

    public function value(): float
    {
        return $this->value;
    }
}
