<!-- LEFT PANE (7 COLS): SCANNER + CATEGORY PILLS + SPACIOUS PRODUCT GRID -->
<section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col overflow-hidden min-h-[420px] lg:min-h-0">

  <!-- Top Bar: Scanner + Search Filter -->
  <div class="p-3 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
    <!-- Barcode / PLU Scanner -->
    <form method="post" action="{{ route('pos.cart.scan') }}" class="flex-1 flex items-center gap-2">
      @csrf
      <div class="relative flex-1">
        <i class="fa-solid fa-barcode text-emerald-600 absolute left-3 top-1/2 -translate-y-1/2 text-sm"></i>
        <input type="text" name="code" id="scanInput" data-keep-focus autofocus autocomplete="off" maxlength="40" inputmode="text"
          placeholder="Enter PLU code..." aria-label="PLU code"
          class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl font-mono text-sm bg-white focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20" />
      </div>
      <button type="submit" class="shrink-0 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold tracking-wide cursor-pointer">
        SEARCH
      </button>
    </form>

    <!-- Live Product Filter -->
    <form method="get" action="{{ route('pos.index') }}" class="sm:w-52">
      <div class="relative">
        <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>
        <input type="text" name="q" id="padFilter" data-keep-focus value="{{ $search }}" placeholder="Filter products..." autocomplete="off"
          class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-600" />
      </div>
    </form>
  </div>

  <!-- Category Filter Strip -->
  <div class="px-3 py-2 bg-white border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto shrink-0" data-scroll-key="cats">
    @foreach ($categories->prepend('All') as $cat)
      <a href="{{ route('pos.index', ['cat' => $cat]) }}"
        class="shrink-0 px-3 py-1.5 rounded-lg text-xs transition cursor-pointer {{ $cat === $category ? 'font-bold bg-slate-900 text-white shadow-2xs' : 'font-medium bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900' }}">
        {{ $cat }}
      </a>
    @endforeach
  </div>

  <!-- Spacious Product Tile Grid -->
  <form method="post" action="{{ route('pos.cart.void') }}" id="quickKeyGrid" data-scroll-key="pad"
    class="flex-1 p-3.5 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2.5 overflow-y-auto content-start bg-slate-50/70">
    @csrf
    @if ($quickKeys->isEmpty())
      <div class="col-span-full py-16 text-center text-sm text-slate-400">
        <i class="fa-solid fa-box-open text-2xl mb-2 block text-slate-300"></i>
        No matching products found.
      </div>
    @endif
    @foreach ($quickKeys as $p)
      @php
        $avail = $p->availableFor($cart);
        $status = $p->stockStatus($avail);
        $out = $status === 'out';
        $badge = match ($status) {
            'out' => ['OUT', 'bg-rose-100 text-rose-700'],
            'low' => [$avail . ' left', 'bg-amber-100 text-amber-800'],
            default => [$avail . ' in stock', 'bg-slate-100 text-slate-500'],
        };
      @endphp
      <button type="submit" formaction="{{ route('pos.cart.add', $p->id) }}" @disabled($out)
        class="text-left p-3 rounded-xl border transition flex flex-col justify-between min-h-[96px] {{ $out ? 'bg-slate-100 border-slate-200 opacity-50 cursor-not-allowed' : 'bg-white hover:bg-emerald-50/50 border-slate-200 hover:border-emerald-500 active:scale-[0.98] shadow-2xs cursor-pointer' }}">
        <div class="flex items-center justify-between gap-1 w-full">
          <span class="font-mono text-[10px] font-semibold text-slate-400">#{{ $p->sku }}</span>
          <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-md {{ $badge[1] }}">{{ $badge[0] }}</span>
        </div>
        <div class="text-xs sm:text-[13px] font-bold text-slate-800 leading-snug line-clamp-2 my-1.5">{{ $p->name }}</div>
        <div class="font-mono text-sm font-extrabold text-emerald-700">@peso($p->price)</div>
      </button>
    @endforeach
  </form>

  <!-- Subtle Last-Scanned Footer -->
  @php($last = $cart->last())
  <div id="lastItemBanner" class="bg-white border-t border-slate-200 px-4 py-2 flex items-center justify-between text-xs text-slate-500 shrink-0">
    <div class="flex items-center gap-2 truncate">
      <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
      <span class="font-semibold text-slate-700 shrink-0">Last added:</span>
      <span class="font-mono truncate">{{ $last['text'] }}</span>
    </div>
    <span class="font-mono font-bold text-slate-900 shrink-0 ml-2">{{ $last['price'] }}</span>
  </div>
</section>