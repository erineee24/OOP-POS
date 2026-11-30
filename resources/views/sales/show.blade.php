@extends('layouts.app')
@section('title', $sale->txn_no)
@section('content')
<main class="max-w-4xl w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2 no-print">
    <h2 class="text-lg font-extrabold">{{ $sale->txn_no }} <span class="ml-2 px-2 py-0.5 rounded text-xs font-bold {{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span></h2>
    <div class="flex gap-2">
      <a href="{{ route('sales.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">← Sales</a>
      <button type="button" data-print class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer"><i class="fa-solid fa-print mr-1"></i>Print</button>
    </div>
  </div>
  @include('partials.errors')
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="print-area bg-white border border-slate-300 rounded-xl p-5 font-mono text-xs text-slate-800">
      @include('partials.receipt-body', ['sale' => $sale])
    </div>
    <div class="space-y-4 no-print">
      @if ($sale->status === \App\Enums\SaleStatus::Voided)
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-4 text-sm">
          <div class="font-extrabold text-rose-800 mb-1">Voided</div>
          <div>By {{ $sale->voidedBy?->name }} on {{ $sale->voided_at?->format('m/d/Y H:i') }}</div>
          <div class="text-slate-700 mt-1">Reason: {{ $sale->void_reason }}</div>
        </div>
      @endif
      @can('void', $sale)
        @if ($sale->status === \App\Enums\SaleStatus::Completed)
          <form method="post" action="{{ route('sales.void', $sale) }}" class="bg-white border border-slate-300 rounded-xl p-4 space-y-3" data-confirm="Void {{ $sale->txn_no }}? Stock will be returned. This cannot be undone.">
            @csrf
            <div class="font-extrabold text-sm">Void this sale</div>
            <p class="text-xs text-slate-600">Cancels the sale, returns every item to stock and marks the payment refunded. A reason is required and is written to the audit trail.</p>
            <input name="reason" required maxlength="255" placeholder="Reason" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
            <button class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer">VOID SALE</button>
          </form>
        @endif
      @endcan
    </div>
  </div>
</main>
@endsection
