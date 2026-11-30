<?php

namespace App\Domain\Payment;

/** The contract every way of paying must follow. SaleService only knows this interface. */
interface PaymentMethodInterface
{
    /** Stored in payments.method and used in URLs: cash | gcash | card */
    public function code(): string;

    public function label(): string;

    /** Does the cashier have to type a reference / approval number? */
    public function requiresReference(): bool;

    /**
     * Validate and "process" the payment for $amountDue.
     * $details may hold 'tendered' (cash) or 'reference' (GCash, card).
     *
     * @throws \App\Exceptions\InvalidPaymentException when the payment cannot be accepted
     */
    public function processPayment(float $amountDue, array $details = []): PaymentResult;
}
