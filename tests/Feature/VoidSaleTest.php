<?php

namespace Tests\Feature;

use App\Domain\Cart\Cart;
use App\Enums\Role;
use App\Enums\SaleStatus;
use App\Exceptions\InvalidSaleTransitionException;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesPosData;
use Tests\TestCase;

class VoidSaleTest extends TestCase
{
    use MakesPosData, RefreshDatabase;

    private function completedSale(): Sale
    {
        $product = $this->makeProduct(stock: 5);
        $cart = new Cart();
        $cart->add($product->id);
        $cart->add($product->id);

        return app(SaleService::class)->checkout($this->makeUser(), $cart);
    }

    public function test_voiding_returns_stock_and_marks_the_sale_voided(): void
    {
        $sale = $this->completedSale();
        $productId = $sale->items->first()->product_id;
        $this->assertSame(3, \App\Models\Product::find($productId)->stock);

        $admin = $this->makeUser(Role::Admin);
        app(SaleService::class)->voidSale($sale, $admin, 'Customer changed mind');

        $this->assertSame(SaleStatus::Voided, $sale->fresh()->status);
        $this->assertSame(5, \App\Models\Product::find($productId)->stock);
        $this->assertSame('refunded', $sale->fresh()->payment->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.voided']);
    }

    public function test_a_sale_cannot_be_voided_twice(): void
    {
        $sale = $this->completedSale();
        $admin = $this->makeUser(Role::Admin);
        app(SaleService::class)->voidSale($sale, $admin, 'first');

        $this->expectException(InvalidSaleTransitionException::class);
        app(SaleService::class)->voidSale($sale, $admin, 'second');
    }

    public function test_a_reason_is_required(): void
    {
        $this->expectException(\App\Exceptions\PosException::class);
        app(SaleService::class)->voidSale($this->completedSale(), $this->makeUser(Role::Admin), '   ');
    }

    public function test_cashier_cannot_void_but_admin_can_over_http(): void
    {
        $sale = $this->completedSale();

        $this->actingAs($this->makeUser(Role::Cashier))
            ->post(route('sales.void', $sale), ['reason' => 'nope'])->assertForbidden();

        $this->actingAs($this->makeUser(Role::Admin))
            ->post(route('sales.void', $sale), ['reason' => 'ok'])->assertRedirect();
        $this->assertSame(SaleStatus::Voided, $sale->fresh()->status);
    }
}
