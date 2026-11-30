<?php

namespace App\Domain\Payment;

class CardPayment extends ReferencedPayment
{
    public function code(): string
    {
        return 'card';
    }

    public function label(): string
    {
        return 'Card';
    }

    protected function referencePattern(): string
    {
        return '/^[A-Z0-9]{6}$/';
    }

    protected function referenceHint(): string
    {
        return 'ENTER THE 6-CHARACTER APPROVAL CODE';
    }
}
