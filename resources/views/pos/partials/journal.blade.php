    <!-- LEFT: ELECTRONIC JOURNAL / ACTIVE TRANSACTION -->
    <section class="lg:col-span-7 xl:col-span-8 bg-white rounded-xl border border-slate-300 shadow-sm flex flex-col overflow-hidden min-h-[580px]">

      <div class="bg-slate-800 text-white px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs font-mono border-b border-slate-700">
        <div class="flex items-center gap-3">
          <span class="text-emerald-400 font-bold"><i class="fa-solid fa-terminal mr-1.5"></i>ELECTRONIC JOURNAL</span>
          <span class="text-slate-500 hidden sm:inline">|</span>
          <span class="text-slate-300">TXN: <strong id="activeTxnNumber" class="text-white">{{ $nextTxnNo }}</strong></span>
        </div>
        <div class="flex items-center gap-3">
          <span class="text-slate-300">CASHIER: <strong class="text-white">{{ auth()->user()->employee_id ?? auth()->user()->name }}</strong></span>
          <span class="text-slate-300 hidden sm:inline">YOUR SALES TODAY: <strong class="text-white">@peso($todayTotal)</strong></span>
          <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-bold text-[11px]">READY TO SCAN</span>
        </div>
      </div>

      <!-- SCAN / PLU LOOKUP: focus stays here so a scanner (which "types" the code + Enter) works continuously -->
      <form method="post" action="{{ route('pos.cart.scan') }}" class="bg-slate-100 border-b border-slate-300 px-3 sm:px-4 py-2.5 flex items-center gap-2 no-print">
        @csrf
        <label for="scanInput" class="shrink-0 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider"><i class="fa-solid fa-barcode text-emerald-600 mr-1"></i>Scan / PLU</label>
        <input type="text" name="code" id="scanInput" data-keep-focus autofocus autocomplete="off" maxlength="40" inputmode="text"
          placeholder="Scan barcode or type PLU / SKU code, then Enter"
          class="flex-1 min-w-0 px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm bg-white focus:outline-none focus:border-emerald-600" />
        <button type="submit" class="shrink-0 px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer">LOOKUP</button>
      </form>

      <!-- Column header -->
      <div class="bg-slate-50 border-b border-slate-300 px-3 sm:px-4 py-2 grid grid-cols-12 gap-2 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider select-none">
        <div class="col-span-2 text-center">QTY</div>
        <div class="col-span-5">ITEM / SKU / DESCRIPTION</div>
        <div class="col-span-2 text-right">UNIT PRICE</div>
        <div class="col-span-3 text-right pr-1">LINE TOTAL / ACTION</div>
      </div>

      <!-- Line-item tape: the -, +, and VOID buttons each post to their own route (formaction) -->
      <form method="post" action="{{ route('pos.cart.void') }}" id="registerTapeContainer"
            data-scroll-key="tape" data-scroll-bottom-on-grow data-lines="{{ count($lineItems) }}"
            class="flex-1 overflow-y-auto divide-y divide-slate-200 bg-white font-mono">
        @csrf
@if (!$lineItems)
        <div class="h-full min-h-[340px] flex flex-col items-center justify-center text-center p-8 text-slate-400 select-none">
          <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3 text-slate-400">
            <i class="fa-solid fa-basket-shopping text-2xl"></i>
          </div>
          <div class="text-sm font-bold text-slate-700 font-sans">{{ strtoupper(config('pos.store_name')) }} REGISTER READY — NEXT CUSTOMER</div>
          <p class="text-xs text-slate-500 font-sans mt-1 max-w-xs">Scan an item or type its PLU/SKU code above, or tap a product key on the right console.</p>
        </div>
@else
  @foreach ($lineItems as $index => $line)
    @php
      $p = $line['product'];
      $canAdd = $p->availableFor($cart) > 0;
    @endphp
        <div class="px-3 sm:px-4 py-2.5 grid grid-cols-12 gap-2 items-center {{ $loop->last ? 'bg-emerald-50/60' : 'hover:bg-slate-50' }} transition">
          <div class="col-span-2 flex items-center justify-center gap-1">
            <button type="submit" formaction="{{ route('pos.cart.adjust', [$p->id, -1]) }}" title="Decrease Qty"
              class="w-6 h-6 rounded bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-xs flex items-center justify-center cursor-pointer">-</button>
            <span class="w-7 text-center text-sm font-extrabold text-slate-900">{{ $line['qty'] }}</span>
            <button type="submit" formaction="{{ route('pos.cart.adjust', [$p->id, 1]) }}" title="Increase Qty" @disabled(!$canAdd)
              class="w-6 h-6 rounded bg-slate-200 hover:bg-slate-300 disabled:opacity-35 disabled:cursor-not-allowed text-slate-800 font-bold text-xs flex items-center justify-center cursor-pointer">+</button>
          </div>

          <div class="col-span-5 min-w-0">
            <div class="text-xs sm:text-sm font-bold text-slate-900 truncate font-sans">{{ $p->name }}</div>
            <div class="text-[11px] text-slate-500 flex items-center gap-2">
              <span class="font-semibold text-emerald-700">SKU {{ $p->sku }}</span>
              <span>&bull;</span>
              <span>{{ $p->unit }}</span>
            </div>
          </div>

          <div class="col-span-2 text-right text-xs sm:text-sm font-semibold text-slate-700">@peso($p->price)</div>

          <div class="col-span-3 flex items-center justify-end gap-2">
            <span class="text-xs sm:text-sm font-extrabold text-slate-950">@peso($p->price * $line['qty'])</span>
            <button type="submit" formaction="{{ route('pos.cart.line.void', $p->id) }}" title="Void Line Item"
              class="px-1.5 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[10px] font-sans font-extrabold transition cursor-pointer">VOID</button>
          </div>
        </div>
  @endforeach
@endif
      </form>

      <!-- Last item banner -->
      @php($last = $cart->last())
      <div id="lastItemBanner" class="bg-slate-100 border-t border-slate-300 px-4 py-2 flex items-center justify-between text-xs">
        <div class="flex items-center gap-2 truncate">
          <span class="font-bold text-emerald-700 uppercase tracking-wider shrink-0">LAST SCANNED:</span>
          <span class="font-mono font-semibold text-slate-700 truncate">{{ $last['text'] }}</span>
        </div>
        <span class="font-mono font-bold text-slate-900 shrink-0 ml-2">{{ $last['price'] }}</span>
      </div>
    </section>
