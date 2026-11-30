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
        <tr><th class="py-2.5 px-3">SKU</th><th class="px-3">Product</th><th class="px-3">Category</th><th class="px-3">Price</th><th class="px-3">On hand</th><th class="px-3">Status</th>@can('restock')<th class="px-3 text-right">Add Items</th>@endcan</tr>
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
              <form method="post" action="{{ route('inventory.restock', $p) }}" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                @csrf
                <div class="inline-flex items-center gap-1">
                  @foreach ([5, 10, 25] as $preset)
                    <button type="button" data-qty-set="{{ $preset }}" class="px-1.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-mono font-bold cursor-pointer">+{{ $preset }}</button>
                  @endforeach
                </div>
                <div class="inline-flex items-center border-2 border-slate-800 rounded-lg overflow-hidden bg-white">
                  <button type="button" data-qty-step="-1" aria-label="Fewer" class="w-7 h-7 bg-slate-200 hover:bg-slate-300 font-extrabold text-slate-800 cursor-pointer">−</button>
                  <input type="number" name="amount" value="1" min="1" max="{{ \App\Services\InventoryService::MAX_RESTOCK }}" step="1" required inputmode="numeric" aria-label="Quantity to add"
                    class="w-14 h-7 text-center text-sm font-mono font-extrabold focus:outline-none" />
                  <button type="button" data-qty-step="1" aria-label="More" class="w-7 h-7 bg-slate-200 hover:bg-slate-300 font-extrabold text-slate-800 cursor-pointer">+</button>
                </div>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer whitespace-nowrap"><i class="fa-solid fa-plus mr-1"></i>ADD ITEMS</button>
              </form>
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
