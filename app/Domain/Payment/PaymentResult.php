<?php

namespace App\Domain\Payment;

/** Immutable outcome of a successful payment. */
final class PaymentResult
{
    public function __construct(
        public readonly string $method,
        public readonly float $amountDue,
        public readonly float $amountTendered,
        public readonly float $change,
        public readonly ?string $reference = null,
    ) {
    }
}
