@extends('layouts.app')
@section('title', $product->exists ? 'Edit Product' : 'New Product')
@section('content')
<main class="max-w-3xl w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">{{ $product->exists ? 'Edit Product' : 'New Product' }}</h2>
  @include('partials.errors')
  <form method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="bg-white border border-slate-300 rounded-xl p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <label class="block text-xs font-extrabold uppercase text-slate-600">SKU
      <input name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="20" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Name
      <input name="name" value="{{ old('name', $product->name) }}" required maxlength="100" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Category
      <select name="category_id" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case">
        <option value="">Choose…</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
      </select></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Unit (e.g. 1 kg, Pack)
      <input name="unit" value="{{ old('unit', $product->unit) }}" required maxlength="20" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Price (₱)
      <input name="price" type="number" step="0.01" min="0.01" value="{{ old('price', $product->price) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Low-stock level
      <input name="reorder_level" type="number" min="0" value="{{ old('reorder_level', $product->reorder_level) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono" /></label>

    @if ($product->exists)
      <div class="text-xs text-slate-600 sm:col-span-2 bg-slate-50 border border-slate-200 rounded-lg p-3">
        On-hand stock: <strong class="font-mono">{{ $product->stock }}</strong>. Stock is protected — it changes only through sales and the
        <a href="{{ route('inventory.index') }}" class="text-emerald-700 font-bold hover:underline">Inventory</a> restock action, so every change is logged.
      </div>
    @else
      <label class="block text-xs font-extrabold uppercase text-slate-600">Opening stock
        <input name="initial_stock" type="number" min="0" value="{{ old('initial_stock', 0) }}" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono" /></label>
    @endif

    <label class="flex items-center gap-2 text-sm font-bold sm:col-span-2">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded" /> Active (can be sold)
    </label>

    <div class="sm:col-span-2 flex justify-end gap-2">
      <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">Cancel</a>
      <button class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Save</button>
    </div>
  </form>
</main>
@endsection
