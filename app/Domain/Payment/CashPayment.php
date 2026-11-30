<?php

namespace App\Domain\Payment;

use App\Exceptions\InvalidPaymentException;
use App\Support\Money;

class CashPayment implements PaymentMethodInterface
{
    public function code(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return 'Cash';
    }

    public function requiresReference(): bool
    {
        return false;
    }

    public function processPayment(float $amountDue, array $details = []): PaymentResult
    {
        // Nothing typed on the keypad = customer paid the exact amount.
        $tendered = (float) ($details['tendered'] ?? $amountDue);
        if ($tendered <= 0) {
            $tendered = $amountDue;
        }

        if (Money::cents($tendered) < Money::cents($amountDue)) {
            throw new InvalidPaymentException('INSUFFICIENT TENDER AMOUNT');
        }

        return new PaymentResult($this->code(), $amountDue, Money::round($tendered), Money::round($tendered - $amountDue));
    }
}
