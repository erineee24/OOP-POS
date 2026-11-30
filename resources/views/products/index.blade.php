@extends('layouts.app')
@section('title', 'Products')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-lg font-extrabold">Products <span class="text-sm font-mono text-slate-500">({{ $products->total() }})</span></h2>
    @can('create', \App\Models\Product::class)
      <a href="{{ route('products.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold"><i class="fa-solid fa-plus mr-1"></i>New Product</a>
    @endcan
  </div>

  <form method="get" action="{{ route('products.index') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap items-end gap-2">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or SKU" data-keep-focus id="productSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm w-56" />
    <select name="category" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All categories</option>
      @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="status" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">Any status</option>
      <option value="active" @selected(request('status') === 'active')>Active</option>
      <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
    </select>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    <a href="{{ route('products.index') }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:underline">Reset</a>
  </form>

  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase tracking-wider">
        <tr><th class="py-2.5 px-3">SKU</th><th class="px-3">Name</th><th class="px-3">Category</th><th class="px-3">Price</th><th class="px-3">Stock</th><th class="px-3">Status</th><th class="px-3 text-right">Actions</th></tr>
      </thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($products as $p)
          <tr class="hover:bg-slate-50">
            <td class="py-2 px-3 font-mono text-xs font-bold text-emerald-700">{{ $p->sku }}</td>
            <td class="px-3 font-bold">{{ $p->name }} <span class="text-xs font-normal text-slate-400">({{ $p->unit }})</span></td>
            <td class="px-3 text-xs">{{ $p->category?->name }}</td>
            <td class="px-3 font-mono">@peso($p->price)</td>
            <td class="px-3 font-mono">{{ $p->stock }}</td>
            <td class="px-3"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $p->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="px-3 text-right whitespace-nowrap">
              @can('update', $p)
                <a href="{{ route('products.edit', $p) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-bold">Edit</a>
              @endcan
              @can('delete', $p)
                <form method="post" action="{{ route('products.destroy', $p) }}" class="inline" data-confirm="Delete {{ $p->name }}? Past sales keep their history.">
                  @csrf @method('DELETE')
                  <button class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold cursor-pointer">Delete</button>
                </form>
              @endcan
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="py-8 text-center text-slate-500 text-sm">No products found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $products->links() }}
</main>
@endsection
