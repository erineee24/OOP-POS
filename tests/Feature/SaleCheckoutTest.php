<?php

namespace Tests\Feature;

use App\Domain\Cart\Cart;
use App\Domain\Discount\PercentageDiscount;
use App\Enums\SaleStatus;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesPosData;
use Tests\TestCase;

class SaleCheckoutTest extends TestCase
{
    use MakesPosData, RefreshDatabase;

    public function test_cash_sale_completes_deducts_stock_and_records_everything(): void
    {
        $cashier = $this->makeUser();
        $product = $this->makeProduct(stock: 10, price: 100.0);

        $cart = new Cart();
        $cart->add($product->id);
        $cart->add($product->id);
        $cart->setTender(500.0);

        $sale = app(SaleService::class)->checkout($cashier, $cart);

        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertSame(224.0, $sale->total);                 // 200 + 12% VAT
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(276.0, $sale->payment->change_due);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => StockMovement::SALE, 'quantity' => -2]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.completed']);
    }

    public function test_sale_with_more_than_available_stock_is_rejected_and_nothing_is_saved(): void
    {
        $product = $this->makeProduct(stock: 1);
        $cart = new Cart();
        $cart->add($product->id);
        $cart->add($product->id);

        try {
            app(SaleService::class)->checkout($this->makeUser(), $cart);
            $this->fail('Expected InsufficientStockException');
        } catch (InsufficientStockException) {
            // expected
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.rejected']);
    }

    public function test_short_cash_tender_is_rejected(): void
    {
        $product = $this->makeProduct(price: 100.0);
        $cart = new Cart();
        $cart->add($product->id);
        $cart->setTender(50.0);

        $this->expectException(InvalidPaymentException::class);
        app(SaleService::class)->checkout($this->makeUser(), $cart);
    }

    public function test_gcash_needs_a_reference_and_charges_the_exact_total(): void
    {
        $product = $this->makeProduct(price: 100.0);
        $cart = new Cart();
        $cart->add($product->id);
        $cart->setPaymentMethod('gcash');

        $sale = app(SaleService::class)->checkout($this->makeUser(), $cart, ['reference' => '1234567890']);
        $this->assertSame('gcash', $sale->payment->method);
        $this->assertSame(0.0, $sale->payment->change_due);

        $this->expectException(InvalidPaymentException::class);
        app(SaleService::class)->checkout($this->makeUser(), $cart, ['reference' => 'bad']);
    }

    public function test_discount_is_applied_before_vat(): void
    {
        $product = $this->makeProduct(price: 100.0);
        $cart = new Cart();
        $cart->add($product->id);
        $cart->applyDiscount(new PercentageDiscount(10));

        $sale = app(SaleService::class)->checkout($this->makeUser(), $cart);

        $this->assertSame(10.0, $sale->discount_amount);
        $this->assertSame(100.8, $sale->total);   // (100 - 10) * 1.12
    }

    public function test_empty_cart_cannot_be_checked_out(): void
    {
        $this->expectException(\App\Exceptions\PosException::class);
        app(SaleService::class)->checkout($this->makeUser(), new Cart());
    }
}
