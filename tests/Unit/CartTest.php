<?php

namespace Tests\Unit;

use App\Domain\Cart\Cart;
use App\Domain\Discount\PercentageDiscount;
use PHPUnit\Framework\TestCase;

class CartTest extends TestCase
{
    private array $prices = [1 => 168.0, 2 => 118.0];

    public function test_totals_add_vat_on_top_of_subtotal(): void
    {
        $cart = new Cart();
        $cart->add(1);
        $cart->add(1);
        $cart->add(2);

        $totals = $cart->totals($this->prices, 0.12);
        $this->assertSame(454.0, $totals['subtotal']);
        $this->assertSame(54.48, $totals['tax']);
        $this->assertSame(508.48, $totals['total']);
        $this->assertSame(3, $totals['units']);
    }

    public function test_discount_is_taken_before_vat(): void
    {
        $cart = new Cart();
        $cart->add(1);
        $cart->applyDiscount(new PercentageDiscount(10));

        $totals = $cart->totals($this->prices, 0.12);
        $this->assertSame(16.8, $totals['discount']);
        $this->assertSame(18.14, $totals['tax']);         // 12% of 151.20
        $this->assertSame(169.34, $totals['total']);
    }

    public function test_vat_can_be_switched_off(): void
    {
        $cart = new Cart();
        $cart->add(2);
        $cart->setVat(false);
        $this->assertSame(118.0, $cart->totals($this->prices, 0.12)['total']);
    }

    public function test_quantity_of_zero_removes_the_line(): void
    {
        $cart = new Cart();
        $cart->add(1);
        $cart->setQuantity(1, 0);
        $this->assertTrue($cart->isEmpty());
    }

    public function test_keypad_builds_centavos_and_ignores_bad_keys(): void
    {
        $cart = new Cart();
        foreach (['1', '0', '5', '0', 'x', '--'] as $key) {
            $cart->press($key);
        }
        $this->assertSame(10.5, $cart->tenderedAmount());
        $cart->press('BACK');
        $this->assertSame(1.05, $cart->tenderedAmount());
        $cart->press('CLEAR');
        $this->assertSame(0.0, $cart->tenderedAmount());
    }

    public function test_tender_status_follows_the_amount_typed(): void
    {
        $cart = new Cart();
        $this->assertSame('empty', $cart->tenderStatus(0.0)['state']);

        $cart->add(2);
        $this->assertSame('exact', $cart->tenderStatus(132.16)['state']);

        $cart->setTender(100.0);
        $short = $cart->tenderStatus(132.16);
        $this->assertSame('short', $short['state']);
        $this->assertFalse($short['canTender']);

        $cart->setTender(200.0);
        $ok = $cart->tenderStatus(132.16);
        $this->assertSame(67.84, $ok['change']);
        $this->assertTrue($ok['canTender']);
    }

    public function test_clear_resets_the_sale_but_keeps_the_vat_setting(): void
    {
        $cart = new Cart();
        $cart->add(1);
        $cart->setVat(false);
        $cart->applyDiscount(new PercentageDiscount(5));
        $cart->clear();

        $this->assertTrue($cart->isEmpty());
        $this->assertNull($cart->discount());
        $this->assertFalse($cart->vatEnabled());
    }

    public function test_cart_survives_a_session_round_trip(): void
    {
        $cart = new Cart();
        $cart->add(1);
        $cart->add(1);
        $cart->applyDiscount(new PercentageDiscount(10));
        $cart->setPaymentMethod('gcash');

        $copy = Cart::fromArray($cart->toArray());
        $this->assertSame([1 => 2], $copy->lines());
        $this->assertSame('percent', $copy->discount()->type());
        $this->assertSame('gcash', $copy->paymentMethod());
    }
}
