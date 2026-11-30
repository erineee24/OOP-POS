<?php

namespace App\Domain\Payment;

use App\Exceptions\InvalidPaymentException;

/** The one place that knows which payment methods exist. */
class PaymentMethodFactory
{
    /** @return array<string, PaymentMethodInterface> keyed by code */
    public function all(): array
    {
        $methods = [new CashPayment(), new GCashPayment(), new CardPayment()];
        $byCode = [];
        foreach ($methods as $method) {
            $byCode[$method->code()] = $method;
        }

        return $byCode;
    }

    public function make(string $code): PaymentMethodInterface
    {
        return $this->all()[$code] ?? throw new InvalidPaymentException('UNKNOWN PAYMENT METHOD');
    }
}
