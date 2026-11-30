<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AuditLogger;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $categories = Category::query()->withCount('products')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . addcslashes((string) $request->query('q'), '%_\\') . '%'))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $data = $request->validate(['name' => ['required', 'string', 'max:40', 'unique:categories,name']]);
        $category = Category::create($data);
        $this->audit->record('category.created', "Category created: {$category->name}", $category);
        Toast::ok("CATEGORY ADDED: {$category->name}");

        return redirect()->route('categories.index');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $data = $request->validate(['name' => ['required', 'string', 'max:40', Rule::unique('categories', 'name')->ignore($category->id)]]);
        $old = $category->name;
        $category->update($data);
        $this->audit->record('category.updated', "Category renamed: {$old} → {$category->name}", $category, ['name' => $old], ['name' => $category->name]);
        Toast::ok('CATEGORY UPDATED');

        return redirect()->route('categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->withTrashed()->exists()) {
            Toast::error("CANNOT DELETE \"{$category->name}\": IT STILL HAS PRODUCTS");

            return redirect()->route('categories.index');
        }
        $category->delete();
        $this->audit->record('category.deleted', "Category deleted: {$category->name}", $category);
        Toast::add("CATEGORY DELETED: {$category->name}", 'warning');

        return redirect()->route('categories.index');
    }
}
