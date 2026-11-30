<?php

namespace Tests\Unit;

use App\Domain\Payment\CardPayment;
use App\Domain\Payment\CashPayment;
use App\Domain\Payment\GCashPayment;
use App\Domain\Payment\PaymentMethodFactory;
use App\Domain\Payment\PaymentMethodInterface;
use App\Exceptions\InvalidPaymentException;
use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{
    public function test_cash_returns_change(): void
    {
        $result = (new CashPayment())->processPayment(508.48, ['tendered' => 600.0]);
        $this->assertSame(91.52, $result->change);
    }

    public function test_cash_with_nothing_tendered_means_exact_amount(): void
    {
        $result = (new CashPayment())->processPayment(100.0, []);
        $this->assertSame(0.0, $result->change);
        $this->assertSame(100.0, $result->amountTendered);
    }

    public function test_cash_short_payment_is_rejected(): void
    {
        $this->expectException(InvalidPaymentException::class);
        (new CashPayment())->processPayment(100.0, ['tendered' => 99.99]);
    }

    public function test_gcash_requires_a_valid_reference(): void
    {
        $this->expectException(InvalidPaymentException::class);
        (new GCashPayment())->processPayment(100.0, ['reference' => 'abc']);
    }

    public function test_gcash_accepts_a_valid_reference_and_charges_exact_amount(): void
    {
        $result = (new GCashPayment())->processPayment(100.0, ['reference' => '1234567890123']);
        $this->assertSame('1234567890123', $result->reference);
        $this->assertSame(0.0, $result->change);
    }

    public function test_card_needs_a_six_character_approval_code(): void
    {
        $this->assertSame('AB12CD', (new CardPayment())->processPayment(50.0, ['reference' => 'ab12cd'])->reference);
        $this->expectException(InvalidPaymentException::class);
        (new CardPayment())->processPayment(50.0, ['reference' => 'AB12']);
    }

    /** Polymorphism: the same call, different behaviour, one contract. */
    public function test_every_method_is_used_through_the_same_interface(): void
    {
        foreach ((new PaymentMethodFactory())->all() as $code => $method) {
            $this->assertInstanceOf(PaymentMethodInterface::class, $method);
            $this->assertSame($code, $method->code());
        }
    }

    public function test_unknown_method_is_rejected(): void
    {
        $this->expectException(InvalidPaymentException::class);
        (new PaymentMethodFactory())->make('bitcoin');
    }
}
