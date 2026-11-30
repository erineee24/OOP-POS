<?php

namespace App\Domain\Payment;

use App\Exceptions\InvalidPaymentException;

/**
 * Shared behaviour for electronic payments: the exact amount is charged
 * and a reference number in the right format must be supplied.
 * Subclasses only say what a valid reference looks like.
 */
abstract class ReferencedPayment implements PaymentMethodInterface
{
    /** Regular expression a valid reference must match. */
    abstract protected function referencePattern(): string;

    /** Human hint shown when the reference is rejected. */
    abstract protected function referenceHint(): string;

    public function requiresReference(): bool
    {
        return true;
    }

    final public function processPayment(float $amountDue, array $details = []): PaymentResult
    {
        $reference = strtoupper(trim((string) ($details['reference'] ?? '')));

        if ($reference === '' || !preg_match($this->referencePattern(), $reference)) {
            throw new InvalidPaymentException(strtoupper($this->label()) . ' REFERENCE INVALID — ' . $this->referenceHint());
        }

        return new PaymentResult($this->code(), $amountDue, $amountDue, 0.0, $reference);
    }
}
