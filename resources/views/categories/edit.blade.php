@extends('layouts.app')
@section('title', 'Rename Category')
@section('content')
<main class="max-w-md w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">Rename Category</h2>
  @include('partials.errors')
  <form method="post" action="{{ route('categories.update', $category) }}" class="bg-white border border-slate-300 rounded-xl p-5 space-y-4">
    @csrf @method('PUT')
    <input name="name" value="{{ old('name', $category->name) }}" required maxlength="40" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <div class="flex justify-end gap-2">
      <a href="{{ route('categories.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">Cancel</a>
      <button class="px-5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-extrabold cursor-pointer">Save</button>
    </div>
  </form>
</main>
@endsection
