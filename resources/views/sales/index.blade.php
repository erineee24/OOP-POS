@extends('layouts.app')
@section('title', 'Sales')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-lg font-extrabold">Sales / Electronic Journal <span class="text-sm font-mono text-slate-500">({{ $sales->total() }})</span></h2>
    <div class="text-xs font-mono flex items-center gap-2"><span class="text-slate-600 font-semibold">COMPLETED TOTAL (FILTERED):</span>
      <span class="font-extrabold text-sm text-white bg-slate-900 px-3 py-1 rounded">@peso($completedTotal)</span></div>
  </div>
  <form method="get" action="{{ route('sales.index') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2 items-end">
    <input name="q" value="{{ request('q') }}" placeholder="TXN no. e.g. CRC-100104" data-keep-focus id="saleSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <select name="status" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">Any status</option>
      @foreach ($statuses as $st)<option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>@endforeach
    </select>
    @if ($cashiers->isNotEmpty())
      <select name="cashier" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
        <option value="">All operators</option>
        @foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected(request('cashier') == $c->id)>{{ $c->name }}</option>@endforeach
      </select>
    @endif
    <label class="text-xs font-bold">From <input type="date" name="from" value="{{ request('from') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="text-xs font-bold">To <input type="date" name="to" value="{{ request('to') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    <a href="{{ route('sales.index') }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:underline">Reset</a>
  </form>
  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase"><tr><th class="py-2.5 px-3">TXN</th><th class="px-3">Date</th><th class="px-3">Operator</th><th class="px-3">Items</th><th class="px-3">Payment</th><th class="px-3">Total</th><th class="px-3">Status</th><th class="px-3"></th></tr></thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($sales as $s)
          <tr class="hover:bg-slate-50">
            <td class="py-2 px-3 font-mono font-extrabold">{{ $s->txn_no }}</td>
            <td class="px-3 font-mono text-xs">{{ $s->created_at->format('m/d/Y H:i') }}</td>
            <td class="px-3 text-xs">{{ $s->cashier?->name }}</td>
            <td class="px-3 font-mono">{{ $s->items_count }}</td>
            <td class="px-3 text-xs font-bold">{{ strtoupper($s->payment?->method ?? '—') }}</td>
            <td class="px-3 font-mono font-extrabold">@peso($s->total)</td>
            <td class="px-3"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $s->status->badgeClass() }}">{{ $s->status->label() }}</span></td>
            <td class="px-3 text-right"><a href="{{ route('sales.show', $s) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-bold">View</a></td>
          </tr>
        @empty
          <tr><td colspan="8" class="py-8 text-center text-slate-500">No sales found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $sales->links() }}
</main>
@endsection
