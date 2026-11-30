    <!-- RIGHT: QUICK-KEY PAD + TOTALS + TENDER -->
    <aside class="lg:col-span-5 xl:col-span-4 flex flex-col gap-3.5">

      <!-- Quick-key product pad -->
      <div class="bg-white rounded-xl border border-slate-300 shadow-sm flex flex-col overflow-hidden">
        <div class="bg-slate-900 text-white px-3.5 py-2 flex items-center justify-between">
          <span class="text-xs font-bold tracking-wide uppercase flex items-center gap-1.5">
            <i class="fa-solid fa-table-cells text-emerald-400"></i> Quick-Key Pad
          </span>
          <form method="get" action="{{ route('pos.index') }}">
            <input type="text" name="q" id="padFilter" data-keep-focus value="{{ $search }}" placeholder="Filter keys... (Enter)" autocomplete="off"
              class="w-32 sm:w-36 px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-emerald-400" />
          </form>
        </div>

        <div class="p-2 bg-slate-100 border-b border-slate-200 flex items-center gap-1 overflow-x-auto" data-scroll-key="cats">
@foreach ($categories->prepend('All') as $cat)
          <a href="{{ route('pos.index', ['cat' => $cat]) }}"
            class="shrink-0 px-2.5 py-1 rounded text-xs transition cursor-pointer {{ $cat === $category ? 'font-bold bg-slate-900 text-white' : 'font-semibold bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}">{{ $cat }}</a>
@endforeach
        </div>

        <form method="post" action="{{ route('pos.cart.void') }}" id="quickKeyGrid" data-scroll-key="pad"
          class="p-2.5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 gap-2 max-h-[245px] overflow-y-auto bg-slate-50">
          @csrf
@if ($quickKeys->isEmpty())
          <div class="col-span-full py-6 text-center text-xs text-slate-500 font-medium">No matching products.</div>
@endif
@foreach ($quickKeys as $p)
  @php
    $avail = $p->availableFor($cart);
    $status = $p->stockStatus($avail);
    $out = $status === 'out';
    $badge = match ($status) {
        'out' => ['OUT', 'bg-rose-100 text-rose-700'],
        'low' => [$avail, 'bg-amber-100 text-amber-800'],
        default => [$avail, 'bg-slate-100 text-slate-600'],
    };
  @endphp
          <button type="submit" formaction="{{ route('pos.cart.add', $p->id) }}" @disabled($out)
            class="text-left p-2 rounded-lg border transition flex flex-col justify-between min-h-[68px] {{ $out ? 'bg-slate-100 border-slate-200 opacity-50 cursor-not-allowed' : 'bg-white hover:bg-emerald-50/70 border-slate-300 hover:border-emerald-600 active:scale-[0.97] shadow-2xs cursor-pointer' }}">
            <div class="flex items-center justify-between gap-1 w-full">
              <span class="font-mono text-[10px] font-bold text-emerald-700">#{{ $p->sku }}</span>
              <span class="text-[9px] font-mono font-bold px-1.5 rounded {{ $badge[1] }}">{{ $badge[0] }}</span>
            </div>
            <div class="text-[11px] font-bold text-slate-900 leading-tight line-clamp-1 my-0.5">{{ $p->name }}</div>
            <div class="font-mono text-xs font-extrabold text-slate-950">@peso($p->price)</div>
          </button>
@endforeach
        </form>
      </div>

      <!-- Totals LCD + discount + payment method + tender keypad -->
      <div class="bg-white rounded-xl border border-slate-300 shadow-sm flex flex-col overflow-hidden">
        <form id="vatForm" method="post" action="{{ route('pos.cart.vat') }}">@csrf</form>

        <div class="bg-slate-950 text-white p-3.5 border-b-2 border-emerald-500">
          <div class="grid grid-cols-3 gap-2 text-xs font-mono pb-2.5 border-b border-slate-800">
            <div>
              <span class="text-slate-400 block text-[10px]">ITEMS</span>
              <span class="text-sm font-bold text-white">{{ $totals['units'] }}</span>
            </div>
            <div>
              <span class="text-slate-400 block text-[10px]">SUBTOTAL</span>
              <span class="text-sm font-bold text-slate-200">@peso($totals['subtotal'])</span>
            </div>
            <div class="text-right">
              <label class="inline-flex items-center justify-end gap-1 text-[10px] text-slate-400 cursor-pointer select-none">
                <input type="checkbox" name="vat" value="1" form="vatForm" data-autosubmit @checked($cart->vatEnabled())
                  class="rounded border-slate-600 bg-slate-800 text-emerald-500 focus:ring-0 cursor-pointer" />
                <span>VAT ({{ rtrim(rtrim(number_format(config('pos.vat_rate') * 100, 2), '0'), '.') }}%)</span>
              </label>
              <span class="block text-sm font-bold text-slate-200">@peso($totals['tax'])</span>
            </div>
          </div>
@if ($totals['discount'] > 0)
          <div class="pt-2 flex items-center justify-between text-xs font-mono text-amber-300">
            <span>DISCOUNT ({{ $cart->discount()->label() }})</span>
            <span class="font-bold">-@peso($totals['discount'])</span>
          </div>
@endif
          <div class="pt-2.5 flex items-baseline justify-between">
            <span class="text-xs font-extrabold tracking-widest text-emerald-400 uppercase">TOTAL DUE</span>
            <span class="font-mono text-3xl font-extrabold text-white tracking-tight">@peso($totals['total'])</span>
          </div>
        </div>

        <div class="p-3 bg-slate-100 space-y-2.5">
          <!-- Discount -->
@if ($cart->discount())
          <form method="post" class="flex items-center justify-between bg-amber-50 border border-amber-300 rounded-lg px-2.5 py-1.5">
            @csrf
            <span class="text-xs font-bold text-amber-900"><i class="fa-solid fa-tag mr-1"></i>{{ $cart->discount()->label() }}</span>
            <button type="submit" formaction="{{ route('pos.cart.discount.clear') }}" class="text-[11px] font-extrabold text-rose-700 hover:underline cursor-pointer">REMOVE</button>
          </form>
@else
          <form method="post" action="{{ route('pos.cart.discount') }}" class="flex items-center gap-1.5">
            @csrf
            <select name="type" class="py-1.5 px-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-800">
              <option value="percent">% off</option>
              <option value="fixed">₱ off</option>
            </select>
            <input type="number" name="value" step="0.01" min="0.01" placeholder="Discount" @disabled($cart->isEmpty())
              class="flex-1 min-w-0 py-1.5 px-2 rounded-lg border border-slate-300 bg-white text-xs font-mono disabled:opacity-50" />
            <button type="submit" @disabled($cart->isEmpty())
              class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-xs font-extrabold cursor-pointer">APPLY</button>
          </form>
@endif

          <!-- Payment method -->
          <form method="post" class="grid grid-cols-3 gap-1.5">
            @csrf
@foreach ($paymentMethods as $code => $method)
            <button type="submit" formaction="{{ route('pos.cart.payment', $code) }}"
              class="py-1.5 rounded-lg text-xs font-extrabold border-2 cursor-pointer {{ $cart->paymentMethod() === $code ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">{{ strtoupper($method->label()) }}</button>
@endforeach
          </form>

          <!-- Tender keypad / reference + complete -->
          <form method="post" action="{{ route('pos.checkout') }}" class="space-y-2.5">
            @csrf
            <button type="submit" formaction="{{ route('pos.checkout') }}" class="hidden" tabindex="-1" aria-hidden="true" @disabled(!$tender['canTender'])></button>

            <div class="grid grid-cols-2 gap-2">
              <div class="bg-white border-2 border-slate-800 rounded-lg px-2.5 py-1.5">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-extrabold text-slate-800 uppercase">TENDERED</span>
                  <span class="text-[10px] font-mono text-slate-400">PHP</span>
                </div>
                <div class="font-mono text-lg font-extrabold text-slate-900 text-right mt-0.5">
                  @peso($tender['state'] === 'noncash' ? $totals['total'] : $cart->tenderedAmount())
                </div>
              </div>
              <div class="bg-white border border-slate-300 rounded-lg px-2.5 py-1.5">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase block">CHANGE DUE</span>
                @switch($tender['state'])
                  @case('exact')
                    <div class="font-mono text-base font-bold text-emerald-700 text-right mt-1">EXACT</div> @break
                  @case('short')
                    <div class="font-mono text-lg font-extrabold text-rose-600 text-right mt-0.5">-@peso($tender['change'])</div> @break
                  @case('change')
                    <div class="font-mono text-lg font-extrabold text-emerald-600 text-right mt-0.5">@peso($tender['change'])</div> @break
                  @default
                    <div class="font-mono text-lg font-extrabold text-slate-700 text-right mt-0.5">@peso(0)</div>
                @endswitch
              </div>
            </div>

@if ($cart->paymentMethod() === 'cash')
            <!-- Quick cash denominations -->
            <div class="grid grid-cols-4 gap-1.5">
              <button type="submit" formaction="{{ route('pos.cart.tender', 'EXACT') }}" class="py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 active:scale-[0.98] text-white font-mono text-xs font-extrabold shadow-2xs transition cursor-pointer">EXACT</button>
  @foreach ([100 => '₱100', 500 => '₱500', 1000 => '₱1,000'] as $amount => $label)
              <button type="submit" formaction="{{ route('pos.cart.tender', $amount) }}" class="py-1.5 rounded-lg bg-white hover:bg-emerald-50 active:scale-[0.98] text-slate-900 border border-slate-300 font-mono text-xs font-bold shadow-2xs transition cursor-pointer">{{ $label }}</button>
  @endforeach
            </div>

            <!-- Numeric keypad -->
  @php
    $keyClass = 'py-2.5 bg-white hover:bg-slate-50 active:bg-slate-200 border border-slate-300 rounded-lg text-base font-bold text-slate-900 shadow-2xs cursor-pointer';
  @endphp
            <div class="grid grid-cols-4 gap-1.5 font-mono">
  @foreach (['7', '8', '9'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
  @endforeach
              <button type="submit" formaction="{{ route('pos.cart.numpad', 'BACK') }}" aria-label="Backspace" class="py-2.5 bg-slate-200 hover:bg-slate-300 active:bg-slate-400 border border-slate-300 rounded-lg text-xs font-bold text-slate-800 shadow-2xs cursor-pointer"><i class="fa-solid fa-delete-left text-sm"></i></button>

  @foreach (['4', '5', '6'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
  @endforeach
              <button type="submit" formaction="{{ route('pos.cart.numpad', 'CLEAR') }}" class="py-2.5 bg-amber-100 hover:bg-amber-200 active:bg-amber-300 border border-amber-300 rounded-lg text-xs font-extrabold text-amber-950 shadow-2xs cursor-pointer">CLR</button>

  @foreach (['1', '2', '3'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
  @endforeach
              <button type="submit" formaction="{{ route('pos.cart.tender', 'EXACT') }}" class="row-span-2 py-2.5 bg-blue-50 hover:bg-blue-100 active:bg-blue-200 border border-blue-300 rounded-lg text-xs font-extrabold text-blue-700 shadow-2xs cursor-pointer flex flex-col items-center justify-center leading-tight">
                <span>EXACT</span><span>AMT</span>
              </button>

              <button type="submit" formaction="{{ route('pos.cart.numpad', '0') }}" class="{{ $keyClass }} col-span-2">0</button>
              <button type="submit" formaction="{{ route('pos.cart.numpad', '00') }}" class="{{ $keyClass }}">00</button>
            </div>
@else
            <div>
              <label for="reference" class="block text-[10px] font-extrabold text-slate-600 uppercase mb-1">
                {{ $paymentMethods[$cart->paymentMethod()]->label() }} reference / approval no.
              </label>
              <input type="text" name="reference" id="reference" data-keep-focus autocomplete="off" maxlength="40"
                placeholder="{{ $cart->paymentMethod() === 'gcash' ? '10-13 digit reference no.' : '6-character approval code' }}"
                class="w-full px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm focus:outline-none focus:border-emerald-600" />
              <p class="text-[11px] text-slate-500 mt-1">The exact total is charged — no change.</p>
            </div>
@endif

            <!-- Void / tender -->
            <div class="grid grid-cols-12 gap-2 pt-1">
              <button type="submit" formaction="{{ route('pos.cart.void') }}" @disabled(!$cart->lines())
                class="col-span-5 py-3 px-2 rounded-lg bg-white hover:bg-rose-50 active:scale-[0.99] disabled:opacity-40 disabled:pointer-events-none text-rose-700 border-2 border-rose-600 font-extrabold text-xs tracking-wide transition cursor-pointer flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-ban"></i><span>VOID TRANSACTION</span>
              </button>
              <button type="submit" formaction="{{ route('pos.checkout') }}" @disabled(!$tender['canTender'])
                class="col-span-7 py-3 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] disabled:bg-slate-300 disabled:text-slate-500 disabled:border-slate-300 disabled:cursor-not-allowed text-white border-2 border-emerald-700 font-extrabold text-xs sm:text-sm tracking-wide shadow-sm transition cursor-pointer flex items-center justify-center gap-2">
                <i class="fa-solid fa-cash-register"></i><span>TENDER / COMPLETE SALE</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </aside>
