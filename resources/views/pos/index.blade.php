@extends('layouts.app')
@section('title', 'Register')

@section('content')
  <main class="flex-1 max-w-[1600px] w-full mx-auto p-2.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:h-[calc(100vh-6rem)] lg:overflow-hidden no-print">
    @include('pos.partials.console')
    @include('pos.partials.journal')
  </main>
@endsection

@section('modals')
  @if (!$cart->isEmpty())
    @include('pos.partials.checkout-modal')
  @endif

  @if ($receipt)
    @include('pos.partials.receipt-modal')
  @endif
@endsection