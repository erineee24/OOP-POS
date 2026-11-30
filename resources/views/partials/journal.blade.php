<!-- RIGHT PANE (5 COLS): CURRENT SALE RECEIPT + CHARGE BUTTON -->
<aside class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col overflow-hidden min-h-[460px] lg:min-h-0">

  <!-- Clean Receipt Header -->
  <div class="px-4 py-3 bg-white border-b border-slate-200 flex items-center justify-between shrink-0">
    <div>
      <div class="flex items-center gap-2">
        <h2 class="text-sm font-extrabold text-slate-900">Current Sale</h2>
        <span id="activeTxnNumber" class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono text-[11px] font-bold">{{ $nextTxnNo }}</span>
      </div>
      <p class="text-[11px] text-slate-400 mt-0.5">Today's sales: <strong class="text-slate-600 font-mono">@peso($todayTotal)</strong></p>
    </div>

    <!-- Clear Cart Button -->
    <form method="post" action="{{ route('pos.cart.void') }}">
      @csrf
      <button type="submit" @disabled(!$cart->lines())
        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-30 disabled:pointer-events-none transition cursor-pointer">
        <i class="fa-solid fa-trash-can mr-1"></i>Clear
      </button>
    </form>
  </div>

  <!-- Scrollable Cart Line Items -->
  <form method="post" action="{{ route('pos.cart.void') }}" id="registerTapeContainer"
        data-scroll-key="tape" data-scroll-bottom-on-grow data-lines="{{ count($lineItems) }}"
        class="flex-1 overflow-y-auto divide-y divide-slate-100 bg-white">
    @csrf
    @if (!$lineItems)
      <div class="h-full min-h-[240px] flex flex-col items-center justify-center text-center p-8 text-slate-400 select-none">
        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center mb-3">
          <i class="fa-solid fa-bag-shopping text-xl text-slate-300"></i>
        </div>
        <div class="text-sm font-bold text-slate-700">No items in cart</div>
        <p class="text-xs text-slate-400 mt-1 max-w-[220px]">Enter a PLU code or click any product tile to start a sale.</p>
      </div>
    @else
      @foreach ($lineItems as $index => $line)
        @php
          $p = $line['product'];
          $canAdd = $p->availableFor($cart) > 0;
        @endphp
        <div class="px-4 py-3 flex items-center justify-between gap-3 {{ $loop->last ? 'bg-emerald-50/40' : 'hover:bg-slate-50/80' }} transition">
          <!-- Item Info -->
          <div class="min-w-0 flex-1">
            <div class="text-sm font-bold text-slate-900 truncate">{{ $p->name }}</div>
            <div class="text-xs text-slate-400 font-mono mt-0.5">@peso($p->price) &times; {{ $line['qty'] }} {{ $p->unit }}</div>
          </div>

          <!-- Qty Stepper -->
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="submit" formaction="{{ route('pos.cart.adjust', [$p->id, -1]) }}" title="Decrease Qty"
              class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center cursor-pointer">-</button>
            <span class="w-6 text-center font-mono text-xs font-extrabold text-slate-900">{{ $line['qty'] }}</span>
            <button type="submit" formaction="{{ route('pos.cart.adjust', [$p->id, 1]) }}" title="Increase Qty" @disabled(!$canAdd)
              class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 disabled:opacity-35 disabled:cursor-not-allowed text-slate-700 font-bold text-xs flex items-center justify-center cursor-pointer">+</button>
          </div>

          <!-- Line Total & Remove -->
          <div class="flex items-center gap-2 shrink-0 text-right">
            <span class="font-mono text-sm font-extrabold text-slate-900 min-w-[68px]">@peso($p->price * $line['qty'])</span>
            <button type="submit" formaction="{{ route('pos.cart.line.void', $p->id) }}" title="Remove item"
              class="w-6 h-6 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 text-xs flex items-center justify-center transition cursor-pointer">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>
      @endforeach
    @endif
  </form>

  <!-- Pinned Summary + Primary Charge CTA -->
  <div class="p-4 bg-slate-50 border-t border-slate-200 space-y-3 shrink-0">
    <form id="vatForm" method="post" action="{{ route('pos.cart.vat') }}">@csrf</form>

    <!-- Discount Input / Badge -->
    @if ($cart->discount())
      <form method="post" class="flex items-center justify-between bg-amber-50 border border-amber-200 rounded-xl px-3 py-1.5">
        @csrf
        <span class="text-xs font-bold text-amber-900"><i class="fa-solid fa-tag mr-1.5"></i>{{ $cart->discount()->label() }}</span>
        <button type="submit" formaction="{{ route('pos.cart.discount.clear') }}" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Remove</button>
      </form>
    @else
      <form method="post" action="{{ route('pos.cart.discount') }}" class="flex items-center gap-1.5">
        @csrf
        <select name="type" class="py-1.5 px-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700">
          <option value="percent">% off</option>
          <option value="fixed">₱ off</option>
        </select>
        <input type="number" name="value" step="0.01" min="0.01" placeholder="Add discount..." @disabled($cart->isEmpty())
          class="flex-1 min-w-0 py-1.5 px-2.5 rounded-lg border border-slate-300 bg-white text-xs font-mono disabled:opacity-50" />
        <button type="submit" @disabled($cart->isEmpty())
          class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 disabled:opacity-40 text-slate-800 text-xs font-bold cursor-pointer">Apply</button>
      </form>
    @endif

    <!-- Totals Breakdown -->
    <div class="space-y-1.5 text-xs border-t border-slate-200 pt-2.5">
      <div class="flex justify-between text-slate-500">
        <span>Subtotal ({{ $totals['units'] }} items)</span>
        <span class="font-mono font-semibold text-slate-700">@peso($totals['subtotal'])</span>
      </div>

      <div class="flex justify-between items-center text-slate-500">
        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
          <input type="checkbox" name="vat" value="1" form="vatForm" data-autosubmit @checked($cart->vatEnabled())
            class="rounded border-slate-300 text-emerald-600 focus:ring-0 cursor-pointer" />
          <span>VAT ({{ rtrim(rtrim(number_format(config('pos.vat_rate') * 100, 2), '0'), '.') }}%)</span>
        </label>
        <span class="font-mono font-semibold text-slate-700">@peso($totals['tax'])</span>
      </div>

      @if ($totals['discount'] > 0)
        <div class="flex justify-between text-amber-700 font-medium">
          <span>Discount</span>
          <span class="font-mono font-bold">-@peso($totals['discount'])</span>
        </div>
      @endif

      <div class="flex justify-between items-baseline pt-2 border-t border-slate-200">
        <span class="text-sm font-extrabold text-slate-900">Total Due</span>
        <span class="font-mono text-2xl font-extrabold text-slate-950">@peso($totals['total'])</span>
      </div>
    </div>

    <!-- Single Primary Action Button -->
    @if ($cart->isEmpty())
      <button type="button" disabled
        class="w-full py-3.5 px-4 rounded-xl bg-slate-200 text-slate-400 font-extrabold text-sm tracking-wide cursor-not-allowed">
        CHARGE @peso(0)
      </button>
    @else
      <a href="{{ request()->fullUrlWithQuery(['modal' => 'checkout']) }}"
        onclick="sessionStorage.setItem('pos_checkout_open', '1')"
        class="w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-extrabold text-sm tracking-wide shadow-sm transition flex items-center justify-between">
        <span>CHARGE</span>
        <span class="font-mono text-base">@peso($totals['total']) <i class="fa-solid fa-arrow-right ml-1.5 text-xs"></i></span>
      </a>
    @endif
  </div>
</aside>