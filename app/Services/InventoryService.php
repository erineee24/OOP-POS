<?php

namespace App\Services;

use App\Exceptions\PosException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Every stock change that is NOT a sale goes through here, and every one leaves a StockMovement + audit row. */
class InventoryService
{
    public const MAX_RESTOCK = 999;

    public function __construct(private AuditLogger $audit)
    {
    }

    /** Opening stock when a product is first created. */
    public function recordInitialStock(Product $product, int $qty, User $by): void
    {
        if ($qty <= 0) {
            return;
        }
        DB::transaction(function () use ($product, $qty, $by) {
            $product->increaseStock($qty);
            $product->save();
            $this->movement($product, $by, StockMovement::INITIAL, $qty, 'Opening stock');
        });
    }

    public function restock(Product $product, int $qty, User $by, ?string $note = null): Product
    {
        if ($qty <= 0 || $qty > self::MAX_RESTOCK) {
            throw new PosException('ENTER A VALID QUANTITY (1-' . self::MAX_RESTOCK . ')');
        }

        return DB::transaction(function () use ($product, $qty, $by, $note) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = $locked->stock;
            $locked->increaseStock($qty);
            $locked->save();

            $this->movement($locked, $by, StockMovement::RESTOCK, $qty, $note);
            $this->audit->record(
                'stock.restocked',
                "Restocked +{$qty}: [{$locked->sku}] {$locked->name}",
                $locked,
                ['stock' => $before],
                ['stock' => $locked->stock],
                $by,
            );

            return $locked;
        });
    }

    /** Replenish every active product at or under its reorder level. Returns how many were topped up. */
    public function restockLow(User $by, int $amount = 10): int
    {
        $count = 0;
        foreach (Product::query()->active()->lowStock()->get() as $product) {
            $this->restock($product, $amount, $by, 'Bulk replenish of low-stock items');
            $count++;
        }

        return $count;
    }

    private function movement(Product $product, User $by, string $type, int $qty, ?string $note): void
    {
        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $by->id,
            'type' => $type,
            'quantity' => $qty,
            'stock_after' => $product->stock,
            'note' => $note,
        ]);
    }
}
