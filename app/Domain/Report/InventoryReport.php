<?php

namespace App\Domain\Report;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Money;
use Carbon\CarbonInterface;

/** Report 2: stock position per product plus what moved in the chosen dates. */
class InventoryReport extends DateRangeReport
{
    public function title(): string
    {
        return 'Inventory & Stock Movement Report';
    }

    public function columns(): array
    {
        return [
            'sku' => 'SKU',
            'name' => 'Product',
            'category' => 'Category',
            'stock' => 'On Hand',
            'status' => 'Status',
            'sold' => 'Units Sold',
            'restocked' => 'Units Restocked',
            'value' => 'Stock Value',
        ];
    }

    protected function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $products = Product::query()->active()->get();

        return [
            'Active SKUs' => (string) $products->count(),
            'Low Stock' => (string) $products->filter(fn ($p) => $p->stockStatus() === 'low')->count(),
            'Out of Stock' => (string) $products->filter(fn ($p) => $p->stockStatus() === 'out')->count(),
            'Inventory Value' => Money::format($products->sum(fn ($p) => $p->stock * $p->price)),
        ];
    }

    protected function rows(CarbonInterface $from, CarbonInterface $to): array
    {
        $moved = StockMovement::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('product_id, type, SUM(quantity) as qty')
            ->groupBy('product_id', 'type')->get()->groupBy('product_id');

        return Product::query()->active()->with('category')->orderBy('name')->get()->map(function (Product $p) use ($moved) {
            $m = $moved->get($p->id, collect());
            $sold = abs((int) $m->where('type', StockMovement::SALE)->sum('qty'));
            $returned = (int) $m->where('type', StockMovement::VOID_RETURN)->sum('qty');
            $restocked = (int) $m->whereIn('type', [StockMovement::RESTOCK, StockMovement::INITIAL])->sum('qty');

            return [
                'sku' => $p->sku,
                'name' => $p->name,
                'category' => $p->category?->name,
                'stock' => $p->stock,
                'status' => ['out' => 'Out of Stock', 'low' => 'Low Stock', 'ok' => 'In Stock'][$p->stockStatus()],
                'sold' => max(0, $sold - $returned),
                'restocked' => $restocked,
                'value' => Money::format($p->stock * $p->price),
            ];
        })->all();
    }
}
