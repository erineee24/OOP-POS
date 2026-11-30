@extends('layouts.app')
@section('title', 'Users & Shifts')
@section('content')
@php
  $activeShifts = \App\Models\StaffShift::with('user')->whereNull('clocked_out_at')->latest('clocked_in_at')->get();
  $recentShifts = \App\Models\StaffShift::with('user')->latest('clocked_in_at')->limit(10)->get();
@endphp
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3">
      <h2 class="text-lg font-extrabold">Users & Shifts <span class="text-sm font-mono text-slate-500">({{ $users->total() }})</span></h2>
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 font-mono text-xs font-extrabold">
        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
        {{ $activeShifts->count() }} ON SHIFT
      </span>
    </div>
    <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold"><i class="fa-solid fa-user-plus mr-1"></i>New User</a>
  </div>

  <!-- Live On-Shift Roster Strip -->
  @if ($activeShifts->isNotEmpty())
    <div class="bg-slate-900 text-white rounded-xl p-3.5 border border-slate-800">
      <div class="text-[11px] font-mono uppercase tracking-wider text-emerald-400 font-extrabold mb-2">Currently On Duty</div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
        @foreach ($activeShifts as $s)
          @php
            $shiftSales = \App\Models\Sale::where('user_id', $s->user_id)->where('created_at', '>=', $s->clocked_in_at)->get();
          @endphp
          <div class="bg-slate-800/90 border border-slate-700 rounded-lg p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div class="font-bold text-xs text-white truncate">{{ $s->user?->name }}</div>
              <div class="text-[10px] font-mono text-slate-400">{{ $s->register_no }} • In {{ $s->clocked_in_at->format('h:i A') }}</div>
            </div>
            <div class="text-right shrink-0 font-mono">
              <div class="text-xs font-extrabold text-emerald-400">@peso($shiftSales->sum('total'))</div>
              <div class="text-[10px] text-slate-400">{{ $shiftSales->count() }} sales</div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  <form method="get" action="{{ route('users.index') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Name, e-mail or employee ID" data-keep-focus id="userSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm w-60" />
    <select name="role" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All roles</option>
      @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach
    </select>
    <select name="status" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">Any status</option>
      <option value="active" @selected(request('status') === 'active')>Active</option>
      <option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option>
    </select>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    <a href="{{ route('users.index') }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:underline">Reset</a>
  </form>

  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase">
        <tr>
          <th class="py-2.5 px-3">Name</th>
          <th class="px-3">Employee ID</th>
          <th class="px-3">Role</th>
          <th class="px-3">Account</th>
          <th class="px-3">Shift Status</th>
          <th class="px-3">Shift Clock</th>
          <th class="px-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-200">
        @foreach ($users as $u)
          @php($shift = $u->activeShift)
          <tr class="hover:bg-slate-50 {{ $shift ? 'bg-emerald-50/30' : '' }}">
            <td class="py-2.5 px-3">
              <div class="font-bold text-slate-900">{{ $u->name }}</div>
              <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
            </td>
            <td class="px-3 font-mono text-xs">{{ $u->employee_id }}</td>
            <td class="px-3 text-xs font-bold">{{ $u->role->label() }}</td>
            <td class="px-3">
              <span class="px-2 py-0.5 rounded text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                {{ $u->is_active ? 'Active' : 'Deactivated' }}
              </span>
            </td>
            <td class="px-3">
              @if ($shift)
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-600 text-white font-mono text-[10px] font-extrabold">
                  <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>ON SHIFT
                </span>
                <div class="text-[10px] font-mono text-slate-500 mt-0.5">
                  In {{ $shift->clocked_in_at->format('h:i A') }} • Float @peso($shift->opening_cash)
                </div>
              @else
                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 font-mono text-[10px] font-bold">OFF SHIFT</span>
              @endif
            </td>
            <td class="px-3 whitespace-nowrap">
              @if ($shift)
                <form method="post" action="{{ route('users.clock-out', $u) }}" class="inline-flex items-center gap-1" data-confirm="Clock out {{ $u->name }}?">
                  @csrf
                  <input type="number" step="0.01" min="0" name="closing_cash" placeholder="Closing ₱"
                    class="w-24 px-2 py-1 border border-slate-300 rounded text-xs font-mono bg-white" />
                  <button class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Clock Out</button>
                </form>
              @else
                <form method="post" action="{{ route('users.clock-in', $u) }}" class="inline-flex items-center gap-1">
                  @csrf
                  <input type="number" step="0.01" min="0" name="opening_cash" placeholder="Float ₱"
                    class="w-24 px-2 py-1 border border-slate-300 rounded text-xs font-mono bg-white" />
                  <button @disabled(! $u->is_active) class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white text-xs font-bold cursor-pointer">Clock In</button>
                </form>
              @endif
            </td>
            <td class="px-3 text-right whitespace-nowrap">
              <a href="{{ route('users.edit', $u) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-bold">Edit</a>
              @can('toggleActive', $u)
                <form method="post" action="{{ route('users.toggle', $u) }}" class="inline" data-confirm="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}?">
                  @csrf
                  <button class="px-2.5 py-1 rounded border text-xs font-bold cursor-pointer {{ $u->is_active ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-600 hover:text-white' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-600 hover:text-white' }}">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
              @endcan
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{ $users->links() }}

  <!-- Recent Shift Logs -->
  <div class="bg-white border border-slate-300 rounded-xl overflow-hidden">
    <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300 text-xs font-extrabold uppercase tracking-wider text-slate-700">
      Recent Shift History
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="border-b border-slate-200 font-mono text-[11px] uppercase text-slate-500">
          <tr>
            <th class="py-2 px-3">Staff</th>
            <th class="px-3">Register</th>
            <th class="px-3">Clock In</th>
            <th class="px-3">Clock Out</th>
            <th class="px-3 text-right">Opening Cash</th>
            <th class="px-3 text-right">Closing Cash</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-mono">
          @forelse ($recentShifts as $log)
            <tr>
              <td class="py-2 px-3 font-sans font-bold text-slate-900">{{ $log->user?->name ?? 'Deleted' }}</td>
              <td class="px-3 text-slate-600">{{ $log->register_no }}</td>
              <td class="px-3">{{ $log->clocked_in_at->format('M d, Y h:i A') }}</td>
              <td class="px-3">
                @if ($log->clocked_out_at)
                  {{ $log->clocked_out_at->format('M d, Y h:i A') }}
                @else
                  <span class="text-emerald-700 font-extrabold">ACTIVE</span>
                @endif
              </td>
              <td class="px-3 text-right">@peso($log->opening_cash)</td>
              <td class="px-3 text-right">{{ $log->closing_cash !== null ? '₱' . number_format((float) $log->closing_cash, 2) : '—' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-5 text-center font-sans text-slate-400">No shift logs recorded yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</main>
@endsection