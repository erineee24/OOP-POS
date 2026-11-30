@extends('layouts.app')
@section('title', $report['title'])
@section('content')
<main class="max-w-[1400px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2 no-print">
    <h2 class="text-lg font-extrabold">{{ $report['title'] }}</h2>
    <button type="button" data-print class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer"><i class="fa-solid fa-print mr-1"></i>Print view</button>
  </div>

  <form method="get" action="{{ route('reports.show', $key) }}" class="bg-white border border-slate-300 rounded-xl p-3 flex flex-wrap gap-2 items-end no-print">
    <label class="text-xs font-bold">From <input type="date" name="from" value="{{ $report['from']->toDateString() }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="text-xs font-bold">To <input type="date" name="to" value="{{ $report['to']->toDateString() }}" class="px-2 py-1.5 border border-slate-300 rounded-lg text-sm" /></label>
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Apply dates</button>
  </form>
  @include('partials.errors')

  <div class="print-area bg-white border border-slate-300 rounded-xl p-5 space-y-4">
    <div>
      <div class="text-base font-extrabold">{{ config('pos.store_name') }} — {{ $report['title'] }}</div>
      <div class="text-xs font-mono text-slate-500">{{ $report['from']->format('M d, Y') }} to {{ $report['to']->format('M d, Y') }} • Printed {{ now()->format('m/d/Y H:i') }} by {{ auth()->user()->name }}</div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
      @foreach ($report['summary'] as $label => $value)
        <div class="border border-slate-300 rounded-lg p-3">
          <div class="text-[10px] font-extrabold uppercase text-slate-500">{{ $label }}</div>
          <div class="font-mono font-extrabold text-sm mt-1">{{ $value }}</div>
        </div>
      @endforeach
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase">
          <tr>@foreach ($report['columns'] as $heading)<th class="py-2 px-3">{{ $heading }}</th>@endforeach</tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          @forelse ($report['rows'] as $row)
            <tr>@foreach (array_keys($report['columns']) as $key2)<td class="py-1.5 px-3 font-mono text-xs">{{ $row[$key2] ?? '' }}</td>@endforeach</tr>
          @empty
            <tr><td colspan="{{ count($report['columns']) }}" class="py-6 text-center text-slate-500">No data for these dates.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</main>
@endsection
