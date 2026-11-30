<!-- CHECKOUT / PAYMENT MODAL -->
@php
  $isOpen = request()->query('modal') === 'checkout' || $errors->any();
@endphp
<div id="checkoutModal" data-modal
  class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs items-center justify-center p-4 no-print {{ $isOpen ? 'flex' : 'hidden' }}">

  <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col">

    <!-- Modal Header -->
    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
      <div>
        <span class="text-[10px] font-mono uppercase tracking-wider text-emerald-400 block">Checkout</span>
        <h3 class="text-base font-extrabold">Total Due: <span class="font-mono">@peso($totals['total'])</span></h3>
      </div>
      <a href="{{ route('pos.index') }}"
        data-modal-close
        onclick="sessionStorage.removeItem('pos_checkout_open')"
        title="Back to cart"
        class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition">
        <i class="fa-solid fa-xmark"></i>
      </a>
    </div>

    <div class="p-4 bg-slate-50 space-y-3.5">
      @if ($errors->any())
        <div class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-300 text-rose-700 text-xs font-bold flex items-center gap-2">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <!-- Payment Method Pills -->
      <form method="post" class="grid grid-cols-3 gap-2">
        @csrf
        @foreach ($paymentMethods as $code => $method)
          <button type="submit" formaction="{{ route('pos.cart.payment', $code) }}"
            class="py-2.5 rounded-xl text-xs font-extrabold border-2 cursor-pointer transition {{ $cart->paymentMethod() === $code ? 'bg-slate-900 text-white border-slate-900 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
            {{ strtoupper($method->label()) }}
          </button>
        @endforeach
      </form>

      <!-- Tender & Complete Form -->
      <form method="post" action="{{ route('pos.checkout') }}" class="space-y-3">
        @csrf

        <!-- Tendered vs Change Boxes -->
        <div class="grid grid-cols-2 gap-2.5">
          <div class="bg-white border-2 border-slate-900 rounded-xl px-3 py-2">
            <span class="text-[10px] font-extrabold text-slate-500 uppercase block">Tendered (PHP)</span>
            <div class="font-mono text-xl font-extrabold text-slate-950 text-right mt-0.5">
              @peso($tender['state'] === 'noncash' ? $totals['total'] : $cart->tenderedAmount())
            </div>
          </div>

          <div class="bg-white border border-slate-200 rounded-xl px-3 py-2">
            <span class="text-[10px] font-extrabold text-slate-500 uppercase block">Change Due</span>
            @switch($tender['state'])
              @case('exact')
                <div class="font-mono text-lg font-bold text-emerald-700 text-right mt-1">EXACT</div> @break
              @case('short')
                <div class="font-mono text-xl font-extrabold text-rose-600 text-right mt-0.5">-@peso($tender['change'])</div> @break
              @case('change')
                <div class="font-mono text-xl font-extrabold text-emerald-600 text-right mt-0.5">@peso($tender['change'])</div> @break
              @default
                <div class="font-mono text-xl font-extrabold text-slate-400 text-right mt-0.5">@peso(0)</div>
            @endswitch
          </div>
        </div>

        @if ($cart->paymentMethod() === 'cash')
          <!-- Quick Bills -->
          <div class="grid grid-cols-4 gap-1.5">
            <button type="submit" formaction="{{ route('pos.cart.tender', 'EXACT') }}"
              class="py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-mono text-xs font-extrabold cursor-pointer">
              EXACT
            </button>
            @foreach ([100 => '₱100', 500 => '₱500', 1000 => '₱1,000'] as $amount => $label)
              <button type="submit" formaction="{{ route('pos.cart.tender', $amount) }}"
                class="py-2 rounded-xl bg-white hover:bg-emerald-50 text-slate-900 border border-slate-200 font-mono text-xs font-bold cursor-pointer">
                {{ $label }}
              </button>
            @endforeach
          </div>

          <!-- Numpad -->
          @php
            $keyClass = 'py-3 bg-white hover:bg-slate-100 active:bg-slate-200 border border-slate-200 rounded-xl text-base font-bold text-slate-900 shadow-2xs cursor-pointer flex items-center justify-center';
          @endphp
          <div class="grid grid-cols-4 gap-1.5 font-mono">
            @foreach (['7', '8', '9'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
            @endforeach
            <button type="submit" formaction="{{ route('pos.cart.numpad', 'BACK') }}" aria-label="Backspace"
              class="py-3 bg-slate-200 hover:bg-slate-300 rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-center">
              <i class="fa-solid fa-delete-left text-sm"></i>
            </button>

            @foreach (['4', '5', '6'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
            @endforeach
            <button type="submit" formaction="{{ route('pos.cart.numpad', 'CLEAR') }}"
              class="py-3 bg-amber-100 hover:bg-amber-200 text-amber-950 rounded-xl text-xs font-extrabold cursor-pointer flex items-center justify-center">
              CLR
            </button>

            @foreach (['1', '2', '3'] as $k)
              <button type="submit" formaction="{{ route('pos.cart.numpad', $k) }}" class="{{ $keyClass }}">{{ $k }}</button>
            @endforeach
            <button type="submit" formaction="{{ route('pos.cart.tender', 'EXACT') }}"
              class="row-span-2 py-3 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-xl text-xs font-extrabold cursor-pointer flex flex-col items-center justify-center leading-tight">
              <span>EXACT</span><span>AMT</span>
            </button>

            <button type="submit" formaction="{{ route('pos.cart.numpad', '0') }}" class="{{ $keyClass }} col-span-2">0</button>
            <button type="submit" formaction="{{ route('pos.cart.numpad', '00') }}" class="{{ $keyClass }}">00</button>
          </div>
        @else
          <!-- Non-Cash Reference Input -->
          <div class="bg-white rounded-xl border border-slate-200 p-3.5">
            <label for="reference" class="block text-xs font-bold text-slate-700 mb-1.5">
              {{ $paymentMethods[$cart->paymentMethod()]->label() }} Reference / Approval No.
            </label>
            <input type="text" name="reference" id="reference" data-keep-focus autofocus autocomplete="off" maxlength="40"
              placeholder="{{ $cart->paymentMethod() === 'gcash' ? '10-13 digit reference no.' : '6-character approval code' }}"
              class="w-full px-3 py-2.5 border-2 border-slate-800 rounded-xl font-mono text-sm focus:outline-none focus:border-emerald-600" />
            <p class="text-[11px] text-slate-500 mt-2">Exact total (@peso($totals['total'])) will be charged.</p>
          </div>
        @endif

        <!-- Complete Sale CTA -->
        <button type="submit" @disabled(!$tender['canTender'])
          class="w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed text-white font-extrabold text-sm tracking-wide shadow-sm transition cursor-pointer flex items-center justify-center gap-2">
          <i class="fa-solid fa-check-circle"></i><span>COMPLETE SALE</span>
        </button>
      </form>
    </div>
  </div>
</div>