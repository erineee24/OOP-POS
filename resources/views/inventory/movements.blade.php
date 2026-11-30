@extends('layouts.app')
@section('title', 'Stock Movements')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex items-center justify-between">
    <h2 class="text-lg font-extrabold">Stock Movements</h2>
    <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">← Inventory</a>
  </div>
  <form method="get" action="{{ route('inventory.movements') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2 items-end">
    <input name="q" value="{{ request('q') }}" placeholder="Product name or SKU" data-keep-focus id="mvSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <select name="type" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All types</option>
      @foreach (['initial', 'restock', 'sale', 'void_return'] as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>@endforeach
    </select>
    <label class="text-xs font-bold">From <input type="date" name="from" value="{{ request('from') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="text-xs font-bold">To <input type="date" name="to" value="{{ request('to') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
  </form>
  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase"><tr><th class="py-2.5 px-3">When</th><th class="px-3">Product</th><th class="px-3">Type</th><th class="px-3">Qty</th><th class="px-3">Stock after</th><th class="px-3">By</th><th class="px-3">Note</th></tr></thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($movements as $m)
          <tr>
            <td class="py-2 px-3 font-mono text-xs">{{ $m->created_at->format('m/d/Y H:i') }}</td>
            <td class="px-3 font-bold">{{ $m->product?->name }} <span class="font-mono text-xs text-slate-400">{{ $m->product?->sku }}</span></td>
            <td class="px-3 text-xs font-bold">{{ $m->type }}</td>
            <td class="px-3 font-mono font-extrabold {{ $m->quantity < 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
            <td class="px-3 font-mono">{{ $m->stock_after }}</td>
            <td class="px-3 text-xs">{{ $m->user?->name }}</td>
            <td class="px-3 text-xs text-slate-500">{{ $m->note }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="py-8 text-center text-slate-500">No movements.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $movements->links() }}
</main>
@endsection
