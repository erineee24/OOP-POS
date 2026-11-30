<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesPosData;
use Tests\TestCase;

/** Encapsulation: the "stock is never negative" invariant. */
class ProductStockTest extends TestCase
{
    use MakesPosData, RefreshDatabase;

    public function test_decrease_stock_cannot_go_below_zero(): void
    {
        $product = $this->makeProduct(stock: 2);

        $this->expectException(InsufficientStockException::class);
        $product->decreaseStock(3);
    }

    public function test_stock_cannot_be_set_negative_directly(): void
    {
        $product = $this->makeProduct(stock: 2);

        $this->expectException(InsufficientStockException::class);
        $product->stock = -1;
    }

    public function test_stock_is_not_mass_assignable(): void
    {
        $product = $this->makeProduct(stock: 2);
        $product->fill(['stock' => 999]);

        $this->assertSame(2, $product->stock);
    }

    public function test_decrease_and_increase_change_stock_by_the_amount(): void
    {
        $product = $this->makeProduct(stock: 5);
        $product->decreaseStock(2);
        $product->increaseStock(4);

        $this->assertSame(7, $product->stock);
    }

    public function test_restock_records_a_movement_and_audit_entry(): void
    {
        $product = $this->makeProduct(stock: 1);
        $admin = $this->makeUser(\App\Enums\Role::Admin);

        app(\App\Services\InventoryService::class)->restock($product, 10, $admin);

        $this->assertSame(11, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'restock', 'quantity' => 10]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'stock.restocked']);
    }

    public function test_invalid_restock_amounts_are_rejected(): void
    {
        $product = $this->makeProduct();
        $this->expectException(\App\Exceptions\PosException::class);
        app(\App\Services\InventoryService::class)->restock($product, 0, $this->makeUser(\App\Enums\Role::Admin));
    }
}
