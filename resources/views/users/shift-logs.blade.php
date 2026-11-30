@extends('layouts.app')
@section('title', 'Staff Shift Logs')

@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4 no-print">

  <!-- Header & Summary KPIs -->
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
    <div class="flex items-center gap-3">
      <a href="{{ route('users.index') }}"
        class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold flex items-center gap-2 transition">
        <i class="fa-solid fa-arrow-left"></i><span>USERS & ROSTER</span>
      </a>
      <div>
        <h1 class="text-lg font-extrabold text-slate-900">User Clock-In / Clock-Out Logs</h1>
        <p class="text-xs text-slate-500">Complete timekeeping audit trail, shift durations, drawer cash, and per-shift sales.</p>
      </div>
    </div>

    <div class="grid grid-cols-3 gap-2.5">
      <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200">
        <span class="text-[10px] font-bold uppercase text-slate-500 block">Total Logs</span>
        <span class="font-mono text-base font-extrabold text-slate-900">{{ number_format($summary['total_shifts']) }}</span>
      </div>
      <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200">
        <span class="text-[10px] font-bold uppercase text-emerald-700 block">Currently In</span>
        <span class="font-mono text-base font-extrabold text-emerald-700">{{ number_format($summary['active_shifts']) }}</span>
      </div>
      <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200">
        <span class="text-[10px] font-bold uppercase text-slate-500 block">Clocked Out</span>
        <span class="font-mono text-base font-extrabold text-slate-700">{{ number_format($summary['completed_shifts']) }}</span>
      </div>
    </div>
  </div>

  <!-- Filter Bar -->
  <form method="get" action="{{ route('shifts.logs') }}"
    class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
    <div class="sm:col-span-4">
      <label for="user_id" class="block text-[11px] font-bold text-slate-600 mb-1">Staff Member</label>
      <select name="user_id" id="user_id" data-autosubmit
        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold focus:outline-none focus:border-slate-900">
        <option value="">All Staff</option>
        @foreach ($staffList as $s)
          <option value="{{ $s->id }}" @selected((string) $userId === (string) $s->id)>
            {{ $s->name }} {{ $s->employee_id ? "({$s->employee_id})" : '' }}
          </option>
        @endforeach
      </select>
    </div>

    <div class="sm:col-span-2">
      <label for="status" class="block text-[11px] font-bold text-slate-600 mb-1">Shift Status</label>
      <select name="status" id="status" data-autosubmit
        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold focus:outline-none focus:border-slate-900">
        <option value="">All Statuses</option>
        <option value="active" @selected($status === 'active')>Clocked In (Active)</option>
        <option value="closed" @selected($status === 'closed')>Clocked Out</option>
      </select>
    </div>

    <div class="sm:col-span-2">
      <label for="from" class="block text-[11px] font-bold text-slate-600 mb-1">From Date</label>
      <input type="date" name="from" id="from" value="{{ $dateFrom }}" data-autosubmit
        class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono text-xs focus:outline-none focus:border-slate-900" />
    </div>

    <div class="sm:col-span-2">
      <label for="to" class="block text-[11px] font-bold text-slate-600 mb-1">To Date</label>
      <input type="date" name="to" id="to" value="{{ $dateTo }}" data-autosubmit
        class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono text-xs focus:outline-none focus:border-slate-900" />
    </div>

    <div class="sm:col-span-2 flex gap-2">
      <button type="submit"
        class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer">
        FILTER
      </button>
      <a href="{{ route('shifts.logs') }}"
        class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center">
        Reset
      </a>
    </div>
  </form>

  <!-- Shift Logs Table -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-slate-900 text-white text-[11px] font-mono uppercase tracking-wider">
            <th class="py-3 px-4">Staff</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-4">Register</th>
            <th class="py-3 px-4">Clock In</th>
            <th class="py-3 px-4">Clock Out</th>
            <th class="py-3 px-4">Duration</th>
            <th class="py-3 px-4 text-right">Shift Sales</th>
            <th class="py-3 px-4 text-right">Opening / Closing Cash</th>
            <th class="py-3 px-4 text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          @forelse ($logs as $log)
            @php
              $endTime = $log->clocked_out_at ?? now();
              $totalMinutes = (int) $log->clocked_in_at->diffInMinutes($endTime);
              $hours = intdiv($totalMinutes, 60);
              $mins = $totalMinutes % 60;
            @endphp
            <tr class="hover:bg-slate-50 {{ $log->isActive() ? 'bg-emerald-50/30' : '' }}">
              <td class="py-3 px-4">
                <div class="font-extrabold text-slate-900">{{ $log->user?->name ?? 'Deleted User' }}</div>
                @if ($log->user?->employee_id)
                  <div class="font-mono text-[10px] text-slate-500">ID: {{ $log->user->employee_id }}</div>
                @endif
              </td>

              <td class="py-3 px-4">
                @if ($log->isActive())
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-600 text-white font-mono text-[10px] font-extrabold">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>CLOCKED IN
                  </span>
                @else
                  <span class="px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 font-mono text-[10px] font-bold">
                    CLOCKED OUT
                  </span>
                @endif
              </td>

              <td class="py-3 px-4 font-mono text-slate-600">{{ $log->register_no }}</td>

              <td class="py-3 px-4 font-mono text-slate-800">
                <div>{{ $log->clocked_in_at->format('M d, Y') }}</div>
                <div class="text-[11px] font-bold text-emerald-700">{{ $log->clocked_in_at->format('h:i:s A') }}</div>
              </td>

              <td class="py-3 px-4 font-mono text-slate-800">
                @if ($log->clocked_out_at)
                  <div>{{ $log->clocked_out_at->format('M d, Y') }}</div>
                  <div class="text-[11px] font-bold text-rose-700">{{ $log->clocked_out_at->format('h:i:s A') }}</div>
                @else
                  <span class="text-slate-400 italic">Still on duty</span>
                @endif
              </td>

              <td class="py-3 px-4 font-mono font-bold text-slate-700">
                {{ $hours }}h {{ str_pad((string) $mins, 2, '0', STR_PAD_LEFT) }}m
              </td>

              <td class="py-3 px-4 font-mono text-right">
                <div class="font-extrabold text-slate-900">@peso($log->sales_total)</div>
                <div class="text-[10px] text-slate-500">{{ $log->sales_count }} orders</div>
              </td>

              <td class="py-3 px-4 font-mono text-right">
                <div class="text-slate-600">In: @peso($log->opening_cash)</div>
                <div class="font-bold text-slate-900">
                  Out: {{ $log->closing_cash !== null ? '₱' . number_format((float) $log->closing_cash, 2) : '—' }}
                </div>
              </td>

              <td class="py-3 px-4 text-right whitespace-nowrap">
                @if ($log->isActive() && $log->user)
                  <form method="post" action="{{ route('users.clock-out', $log->user) }}" class="inline-flex items-center gap-1" data-confirm="Clock out {{ $log->user->name }}?">
                    @csrf
                    <input type="number" step="0.01" min="0" name="closing_cash" placeholder="Closing ₱"
                      class="w-24 px-2 py-1 border border-slate-300 rounded text-xs font-mono bg-white" />
                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                      Clock Out
                    </button>
                  </form>
                @elseif ($log->notes)
                  <span class="text-[11px] text-slate-500 italic" title="{{ $log->notes }}">{{ \Illuminate\Support\Str::limit($log->notes, 24) }}</span>
                @else
                  <span class="text-slate-300">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="py-10 text-center text-slate-400 font-semibold">
                No clock-in or clock-out records match the selected filters.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($logs->hasPages())
      <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
        {{ $logs->links() }}
      </div>
    @endif
  </div>
</main>
@endsection