<?php

namespace Tests\Unit;

use App\Domain\Discount\DiscountFactory;
use App\Domain\Discount\FixedDiscount;
use App\Domain\Discount\PercentageDiscount;
use App\Exceptions\InvalidDiscountException;
use PHPUnit\Framework\TestCase;

class DiscountTest extends TestCase
{
    public function test_percentage_discount_is_a_share_of_the_subtotal(): void
    {
        $this->assertSame(50.0, (new PercentageDiscount(10))->amountFor(500.0));
    }

    public function test_fixed_discount_is_a_flat_amount(): void
    {
        $this->assertSame(30.0, (new FixedDiscount(30))->amountFor(500.0));
    }

    public function test_discount_never_exceeds_the_subtotal(): void
    {
        $this->assertSame(20.0, (new FixedDiscount(100))->amountFor(20.0));
    }

    public function test_percentage_above_the_store_limit_is_rejected(): void
    {
        $this->expectException(InvalidDiscountException::class);
        new PercentageDiscount(75);
    }

    public function test_zero_or_negative_values_are_rejected(): void
    {
        $this->expectException(InvalidDiscountException::class);
        new FixedDiscount(0);
    }

    public function test_fixed_discount_larger_than_subtotal_is_not_applicable(): void
    {
        $this->expectException(InvalidDiscountException::class);
        (new FixedDiscount(300))->assertApplicableTo(200.0);
    }

    public function test_factory_returns_the_right_subclass(): void
    {
        $this->assertInstanceOf(PercentageDiscount::class, DiscountFactory::make('percent', 5));
        $this->assertInstanceOf(FixedDiscount::class, DiscountFactory::make('fixed', 5));
    }
}
