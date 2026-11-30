<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Master data: products. Search, filter, paginate; admins can create / edit / delete. */
class ProductController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::query()->with('category')
            ->search($request->query('q'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->when($request->query('status') === 'active', fn ($q) => $q->active())
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('products.index', ['products' => $products, 'categories' => Category::orderBy('name')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('products.form', ['product' => new Product(['is_active' => true, 'reorder_level' => config('pos.default_reorder_level')]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(ProductRequest $request, InventoryService $inventory): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $data = $request->validated();
        $initial = (int) ($data['initial_stock'] ?? 0);
        $product = Product::create(Arr::except($data, ['initial_stock']) + ['is_active' => $request->boolean('is_active')]);
        $inventory->recordInitialStock($product, $initial, $request->user());

        $this->audit->record('product.created', "Product created: [{$product->sku}] {$product->name}", $product, [], Arr::only($product->getAttributes(), ['sku', 'name', 'price', 'stock']));
        Toast::ok("PRODUCT SAVED: {$product->name}");

        return redirect()->route('products.index');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->fill($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $new = $product->getDirty();
        $old = Arr::only($product->getOriginal(), array_keys($new));
        $product->save();

        if ($new) {
            $this->audit->record('product.updated', "Product updated: [{$product->sku}] {$product->name}", $product, $old, $new);
        }
        Toast::ok("PRODUCT UPDATED: {$product->name}");

        return redirect()->route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();   // soft delete: past sales keep their history
        $this->audit->record('product.deleted', "Product deleted: [{$product->sku}] {$product->name}", $product);
        Toast::add("PRODUCT DELETED: {$product->name}", 'warning');

        return redirect()->route('products.index');
    }
}
