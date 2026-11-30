@extends('layouts.app')
@section('title', 'Register')

@section('content')
  <main class="flex-1 max-w-[1600px] w-full mx-auto p-2.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-stretch no-print">
    @include('pos.partials.journal')
    @include('pos.partials.console')
  </main>
@endsection

@section('modals')
  @if ($receipt)
    @include('pos.partials.receipt-modal')
  @endif
@endsection
