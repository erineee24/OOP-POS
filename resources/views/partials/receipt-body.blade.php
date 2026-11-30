{{-- Shared by the receipt pop-up on the register and the sale detail page. Expects $sale (with items, payment, cashier). --}}
@php($pay = $sale->payment)
<div class="text-center border-b border-dashed border-slate-300 pb-3">
  <div class="text-base font-extrabold tracking-tight text-slate-900">{{ strtoupper(config('pos.store_name')) }}</div>
  <div class="text-[11px] text-slate-500">{{ strtoupper(config('pos.branch_name')) }} &bull; {{ strtoupper(config('pos.register_name')) }}</div>
  <div class="text-[11px] text-slate-500">VAT REG TIN: {{ config('pos.vat_tin') }}</div>
  <div class="text-[11px] text-slate-500">OPERATOR: {{ $sale->cashier->operatorLabel() }}</div>
  <div class="mt-1.5 font-bold text-slate-900">{{ $sale->txn_no }}</div>
  <div class="text-[11px] text-slate-500">{{ ($sale->completed_at ?? $sale->created_at)->format('m/d/Y H:i:s') }}</div>
  @if ($sale->status === \App\Enums\SaleStatus::Voided)
    <div class="mt-2 inline-block px-3 py-1 border-2 border-rose-600 text-rose-700 font-extrabold tracking-widest">*** VOIDED ***</div>
  @endif
</div>

<div class="space-y-2 border-b border-dashed border-slate-300 py-3">
  @foreach ($sale->items as $i)
    <div class="flex justify-between items-start gap-2">
      <div>
        <div class="font-bold text-slate-900">{{ $i->name }}</div>
        <div class="text-[11px] text-slate-500">SKU {{ $i->sku }} &bull; {{ $i->qty }} × @peso($i->unit_price)</div>
      </div>
      <span class="font-bold text-slate-900 shrink-0">@peso($i->line_total)</span>
    </div>
  @endforeach
</div>

<div class="space-y-1 pt-3">
  <div class="flex justify-between"><span>SUBTOTAL</span><span>@peso($sale->subtotal)</span></div>
  @if ($sale->discount_amount > 0)
    <div class="flex justify-between text-amber-700"><span>DISCOUNT</span><span>-@peso($sale->discount_amount)</span></div>
  @endif
  <div class="flex justify-between"><span>VAT ({{ rtrim(rtrim(number_format(config('pos.vat_rate') * 100, 2), '0'), '.') }}%)</span><span>@peso($sale->tax)</span></div>
  <div class="flex justify-between text-sm font-extrabold text-slate-950 pt-1 border-t border-slate-200"><span>TOTAL</span><span>@peso($sale->total)</span></div>
  @if ($pay)
    <div class="flex justify-between pt-1"><span>PAID BY {{ strtoupper($pay->method) }}</span><span>@peso($pay->amount_tendered)</span></div>
    @if ($pay->reference)<div class="flex justify-between"><span>REF NO.</span><span>{{ $pay->reference }}</span></div>@endif
    <div class="flex justify-between font-bold text-slate-950"><span>CHANGE DUE</span><span>@peso($pay->change_due)</span></div>
  @endif
</div>

<div class="text-center pt-3 mt-3 border-t border-dashed border-slate-300 text-[11px] text-slate-500">
  <div>ITEMS SOLD: {{ $sale->items->sum('qty') }}</div>
  <div class="mt-1 font-bold text-slate-700">THANK YOU FOR SHOPPING AT {{ strtoupper(config('pos.store_name')) }}!</div>
</div>
