@extends('layouts.app')
@section('title', 'Audit Trail')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">Audit Trail <span class="text-sm font-mono text-slate-500">({{ $logs->total() }})</span></h2>
  <form method="get" action="{{ route('audit.index') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2 items-end">
    <input name="q" value="{{ request('q') }}" placeholder="Search description" data-keep-focus id="auditSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <select name="action" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All events</option>
      @foreach ($groups as $g)<option value="{{ $g }}" @selected(request('action') === $g)>{{ $g }}.*</option>@endforeach
    </select>
    <select name="user" class="px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <option value="">All users</option>
      @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach
    </select>
    <label class="text-xs font-bold">From <input type="date" name="from" value="{{ request('from') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="text-xs font-bold">To <input type="date" name="to" value="{{ request('to') }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    <a href="{{ route('audit.index') }}" class="px-3 py-2 text-xs font-bold text-slate-600 hover:underline">Reset</a>
  </form>
  <div class="bg-white border border-slate-300 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase"><tr><th class="py-2.5 px-3">When</th><th class="px-3">User</th><th class="px-3">Event</th><th class="px-3">Description</th><th class="px-3">Changes</th><th class="px-3">IP</th></tr></thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($logs as $l)
          <tr class="align-top">
            <td class="py-2 px-3 font-mono text-xs whitespace-nowrap">{{ $l->created_at->format('m/d/Y H:i:s') }}</td>
            <td class="px-3 text-xs">{{ $l->user?->name ?? 'system' }}</td>
            <td class="px-3 text-xs font-mono font-bold text-emerald-700">{{ $l->action }}</td>
            <td class="px-3 text-xs">{{ $l->description }}</td>
            <td class="px-3 text-[11px] font-mono text-slate-500">
              @if ($l->old_values) <div>old: {{ json_encode($l->old_values) }}</div> @endif
              @if ($l->new_values) <div>new: {{ json_encode($l->new_values) }}</div> @endif
            </td>
            <td class="px-3 text-[11px] font-mono text-slate-400">{{ $l->ip_address }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="py-8 text-center text-slate-500">No audit entries.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $logs->links() }}
</main>
@endsection
