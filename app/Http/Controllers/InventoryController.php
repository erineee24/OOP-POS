<?php

namespace App\Http\Controllers;

use App\Exceptions\PosException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\InventoryService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Stock levels and adding stock (admins and cashiers). Every addition is logged as a StockMovement + audit entry. */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()->active()->with('category')
            ->search($request->query('q'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->when($request->query('status') === 'low', fn ($q) => $q->lowStock()->where('stock', '>', 0))
            ->when($request->query('status') === 'out', fn ($q) => $q->where('stock', 0))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('inventory.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'lowCount' => Product::lowStockCount(),
        ]);
    }

    public function movements(Request $request): View
    {
        $movements = StockMovement::query()->with(['product', 'user'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->withTrashed()->search($request->query('q'))))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest('id')->paginate(15)->withQueryString();

        return view('inventory.movements', compact('movements'));
    }

    public function restock(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        Gate::authorize('restock');
        $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:' . InventoryService::MAX_RESTOCK]]);

        try {
            $inventory->restock($product, (int) $request->input('amount'), $request->user());
            Toast::ok("RESTOCKED +{$request->input('amount')}: [{$product->sku}] {$product->name}");
        } catch (PosException $e) {
            Toast::warn($e->getMessage());
        }

        return back();
    }

    public function restockLow(Request $request, InventoryService $inventory): RedirectResponse
    {
        Gate::authorize('restock');

        $updated = $inventory->restockLow($request->user());
        $updated === 0
            ? Toast::add('ALL SKUS ARE WELL-STOCKED', 'scan')
            : Toast::ok("REPLENISHED $updated LOW-STOCK SKU(S) (+10 UNITS)");

        return back();
    }
}
