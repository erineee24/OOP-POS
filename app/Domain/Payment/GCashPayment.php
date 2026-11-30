<?php

namespace App\Domain\Payment;

class GCashPayment extends ReferencedPayment
{
    public function code(): string
    {
        return 'gcash';
    }

    public function label(): string
    {
        return 'GCash';
    }

    protected function referencePattern(): string
    {
        return '/^\d{10,13}$/';
    }

    protected function referenceHint(): string
    {
        return 'ENTER THE 10-13 DIGIT GCASH REF NO.';
    }
}
