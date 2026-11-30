@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-lg font-extrabold">Inventory <span class="text-xs ml-2 bg-amber-400 text-slate-950 font-extrabold px-2 py-0.5 rounded">{{ $lowCount }} LOW</span></h2>
    <div class="flex gap-2">
      <a href="{{ route('inventory.movements') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold"><i class="fa-solid fa-clock-rotate-left mr-1"></i>Stock Movements</a>
      @can('restock')
        <form method="post" action="{{ route('inventory.restock-low') }}" data-confirm="Add +10 units to every low-stock item?">
          @csrf
          <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer"><i class="fa-solid fa-truck-ramp-box mr-1"></i>Restock All Low Items (+10)</button>
        </form>
      @endcan
    </div>
  </div>

  <form method="get" action="{{ route('inventory.index') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search name or SKU" data-keep-focus id="invSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm w-56" />
    <select name="category" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All categories</option>
      @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="status" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">Any stock level</option>
      <option value="low" @selected(request('status') === 'low')>Low stock</option>
      <option value="out" @selected(request('status') === 'out')>Out of stock</option>
    </select>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    <a href="{{ route('inventory.index') }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:underline">Reset</a>
  </form>

  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase tracking-wider">
        <tr><th class="py-2.5 px-3">SKU</th><th class="px-3">Product</th><th class="px-3">Category</th><th class="px-3">Price</th><th class="px-3">On hand</th><th class="px-3">Status</th>@can('restock')<th class="px-3 text-right">Replenish</th>@endcan</tr>
      </thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($products as $p)
          @php($s = $p->stockStatus())
          <tr class="hover:bg-slate-50">
            <td class="py-2 px-3 font-mono text-xs font-bold text-emerald-700">{{ $p->sku }}</td>
            <td class="px-3 font-bold">{{ $p->name }} <span class="text-xs font-normal text-slate-400">({{ $p->unit }})</span></td>
            <td class="px-3 text-xs">{{ $p->category?->name }}</td>
            <td class="px-3 font-mono">@peso($p->price)</td>
            <td class="px-3 font-mono font-extrabold">{{ $p->stock }}</td>
            <td class="px-3"><span class="px-2 py-0.5 rounded text-xs font-bold {{ ['out' => 'bg-rose-100 text-rose-800', 'low' => 'bg-amber-100 text-amber-900', 'ok' => 'bg-emerald-100 text-emerald-800'][$s] }}">{{ ['out' => 'Out of Stock', 'low' => 'Low Stock', 'ok' => 'In Stock'][$s] }}</span></td>
            @can('restock')
            <td class="px-3 text-right">
              <div class="inline-flex items-center gap-1.5">
                <form method="post" action="{{ route('inventory.restock', $p) }}">@csrf
                  <button name="amount" value="10" class="px-2.5 py-1 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">+10 Restock</button></form>
                <form method="post" action="{{ route('inventory.restock', $p) }}" class="flex items-center border border-slate-300 rounded overflow-hidden">@csrf
                  <input type="number" name="amount" min="1" max="999" placeholder="Qty" required class="w-16 px-2 py-1 text-xs font-mono focus:outline-none" />
                  <button class="px-2 py-1 bg-slate-200 hover:bg-emerald-600 hover:text-white text-xs font-bold cursor-pointer">Add</button></form>
              </div>
            </td>
            @endcan
          </tr>
        @empty
          <tr><td colspan="7" class="py-8 text-center text-slate-500">No products match.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $products->links() }}
</main>
@endsection
