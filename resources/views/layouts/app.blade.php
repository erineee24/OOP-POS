<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'POS') — {{ config('pos.store_name') }} • {{ config('pos.register_name') }}</title>
  @include('partials.head-assets')
  <script src="{{ asset('js/pos.js') }}" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased min-h-screen selection:bg-emerald-100 selection:text-emerald-950">
@php
  $me = auth()->user();
  $myShift = $me->activeShift;
  $onShiftCount = \App\Models\StaffShift::whereNull('clocked_out_at')->count();
  $toasts = session()->pull('toasts', []);
  $navLink = fn (bool $active) => 'shrink-0 px-3 py-2 text-xs sm:text-sm font-bold rounded-t-lg border-b-4 transition '
      . ($active ? 'border-emerald-500 text-white bg-slate-900' : 'border-transparent text-slate-300 hover:text-white hover:bg-slate-700/60');
@endphp

{{-- Everything inside #app-root is swapped in place by public/js/pos.js, so buttons never reload the page or reset scrolling. --}}
<div id="app-root" class="min-h-screen flex flex-col">

  <!-- TOP REGISTER STATUS BAR -->
  <header class="bg-slate-900 text-white sticky top-0 z-30 shadow-md no-print">
    <div class="max-w-[1600px] mx-auto px-3 sm:px-5 h-14 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 shrink-0">
        <div class="w-9 h-9 rounded-lg bg-emerald-600 border border-emerald-400/40 flex items-center justify-center shadow-inner">
          <i class="fa-solid fa-cash-register text-white"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-none">{{ config('pos.store_name') }} POS</h1>
            <span class="hidden sm:inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-slate-800 text-[11px] font-mono font-semibold text-emerald-300 border border-emerald-500/30">
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>ONLINE
            </span>
          </div>
          <p class="text-[11px] text-slate-300 font-mono mt-0.5">
            {{ config('pos.register_name') }} &bull; {{ config('pos.branch_name') }} &bull; <span id="liveClock">--:--:--</span>
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 text-xs font-mono min-w-0">
        <div class="hidden md:flex items-center gap-3 bg-slate-800/90 px-3 py-1.5 rounded-lg border border-slate-700 min-w-0">
          <span class="text-slate-400">OPERATOR:</span>
          <span class="font-bold text-white truncate" data-operator>{{ $me->operatorLabel() }}</span>
          <span class="text-slate-600">|</span>
          <span class="font-bold text-emerald-400">{{ strtoupper($me->role->value) }}</span>
        </div>

        <!-- Quick Self Shift Clock-In / Clock-Out -->
        @if ($myShift)
          <form method="post" action="{{ route('users.clock-out', $me) }}" data-confirm="End your current shift?">
            @csrf
            <button type="submit" title="On shift since {{ $myShift->clocked_in_at->format('h:i A') }}"
              class="px-2.5 py-2 rounded-lg bg-emerald-600/20 hover:bg-rose-600 text-emerald-300 hover:text-white border border-emerald-500/40 hover:border-rose-500 font-bold text-xs flex items-center gap-1.5 cursor-pointer transition">
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
              <span class="hidden sm:inline">On Shift ({{ $myShift->clocked_in_at->format('h:i A') }})</span>
            </button>
          </form>
        @else
          <form method="post" action="{{ route('users.clock-in', $me) }}">
            @csrf
            <button type="submit"
              class="px-2.5 py-2 rounded-lg bg-amber-500/20 hover:bg-emerald-600 text-amber-300 hover:text-white border border-amber-500/40 hover:border-emerald-500 font-bold text-xs flex items-center gap-1.5 cursor-pointer transition">
              <i class="fa-solid fa-clock"></i>
              <span class="hidden sm:inline">Clock In</span>
            </button>
          </form>
        @endif

        <a href="{{ request()->fullUrlWithQuery(['modal' => 'operator']) }}" id="changeOperatorBtn"
           class="px-3 py-2 rounded-lg bg-white hover:bg-slate-100 text-slate-900 font-bold text-xs border border-slate-300 flex items-center gap-1.5">
          <i class="fa-solid fa-user-gear text-emerald-600"></i><span class="hidden sm:inline">Change Operator</span>
        </a>
        <a href="{{ route('profile.edit') }}" title="My profile" class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 flex items-center justify-center">
          <i class="fa-solid fa-id-badge"></i>
        </a>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button type="submit" title="Sign out" class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-rose-700 border border-slate-700 flex items-center justify-center cursor-pointer">
            <i class="fa-solid fa-right-from-bracket"></i>
          </button>
        </form>
      </div>
    </div>

    <nav class="bg-slate-800 border-t border-slate-700">
      <div class="max-w-[1600px] mx-auto px-3 sm:px-5 flex items-end gap-1 overflow-x-auto" data-scroll-key="nav">
        <a href="{{ route('pos.index') }}" class="{{ $navLink(request()->routeIs('pos.*')) }}"><i class="fa-solid fa-cash-register mr-1.5"></i>Register</a>
        <a href="{{ route('products.index') }}" class="{{ $navLink(request()->routeIs('products.*')) }}"><i class="fa-solid fa-box mr-1.5"></i>Products</a>
        <a href="{{ route('inventory.index') }}" class="{{ $navLink(request()->routeIs('inventory.*')) }}">
          <i class="fa-solid fa-boxes-stacked mr-1.5"></i>Inventory
          @if ($lowStockCount > 0)<span class="ml-1 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-1.5 py-0.5 rounded">{{ $lowStockCount }} LOW</span>@endif
        </a>
        <a href="{{ route('sales.index') }}" class="{{ $navLink(request()->routeIs('sales.*')) }}"><i class="fa-solid fa-receipt mr-1.5"></i>Sales</a>
        @can('view-reports')
          <a href="{{ route('reports.show', 'sales') }}" class="{{ $navLink(request()->is('reports/sales')) }}"><i class="fa-solid fa-chart-line mr-1.5"></i>Sales Report</a>
          <a href="{{ route('reports.show', 'inventory') }}" class="{{ $navLink(request()->is('reports/inventory')) }}"><i class="fa-solid fa-clipboard-list mr-1.5"></i>Stock Report</a>
        @endcan
        @can('viewAny', \App\Models\Category::class)
          <a href="{{ route('categories.index') }}" class="{{ $navLink(request()->routeIs('categories.*')) }}"><i class="fa-solid fa-tags mr-1.5"></i>Categories</a>
        @endcan
        @can('view-audit')
          <a href="{{ route('audit.index') }}" class="{{ $navLink(request()->routeIs('audit.*')) }}"><i class="fa-solid fa-shield-halved mr-1.5"></i>Audit Trail</a>
        @endcan
        @can('viewAny', \App\Models\User::class)
          <a href="{{ route('users.index') }}" class="{{ $navLink(request()->routeIs('users.*')) }}">
            <i class="fa-solid fa-users mr-1.5"></i>Users
            @if ($onShiftCount > 0)<span class="ml-1 bg-emerald-500 text-slate-950 text-[10px] font-extrabold px-1.5 py-0.5 rounded">{{ $onShiftCount }} ON</span>@endif
          </a>
        @endcan
        <a href="{{ route('shifts.logs') }}" class="{{ $navLink(request()->routeIs('shifts.*')) }}">
          <i class="fa-solid fa-business-time mr-1.5"></i>Shift Logs
        </a>
      </div>
    </nav>
  </header>

  <!-- Toast messages (queued with App\Support\Toast) -->
  <div id="toastContainer" class="fixed bottom-4 left-4 z-50 flex flex-col gap-2 pointer-events-none no-print">
@foreach ($toasts as $t)
  @if ($t['msg'] === '')
    <i class="hidden" @if($t['beep']) data-beep="{{ $t['beep'] }}" @endif></i>
  @else
    @php
      $theme = match ($t['type']) { 'scan' => 'bg-slate-900 text-white border-emerald-400', 'warning' => 'bg-amber-50 text-amber-950 border-amber-500', default => 'bg-rose-950 text-white border-rose-500' };
      $icon = match ($t['type']) { 'scan' => 'fa-circle-check text-emerald-400', 'warning' => 'fa-triangle-exclamation text-amber-600', default => 'fa-circle-xmark text-rose-400' };
    @endphp
    <div data-toast @if($t['beep']) data-beep="{{ $t['beep'] }}" @endif class="pointer-events-auto flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg border-l-4 shadow-xl font-mono text-xs font-semibold transition-all duration-200 transform {{ $theme }}">
      <i class="fa-solid {{ $icon }}"></i><span>{{ $t['msg'] }}</span>
    </div>
  @endif
@endforeach
  </div>

  @yield('content')

  @yield('modals')

  @if (request()->query('modal') === 'operator')
    @include('partials.operator-modal')
  @endif
</div>
</body>
</html>