@extends('layouts.app')
@section('title', 'Categories')
@section('content')
<main class="max-w-3xl w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">Categories</h2>
  @include('partials.errors')
  <form method="post" action="{{ route('categories.store') }}" class="bg-white border border-slate-300 rounded-xl p-3 flex gap-2">
    @csrf
    <input name="name" placeholder="New category name" required maxlength="40" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Add</button>
  </form>
  <form method="get" action="{{ route('categories.index') }}" class="flex gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search" data-keep-focus id="catSearch" class="px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    <button class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold cursor-pointer">Search</button>
  </form>
  <div class="bg-white border border-slate-300 rounded-xl overflow-hidden">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase"><tr><th class="py-2.5 px-3">Name</th><th class="px-3">Products</th><th class="px-3 text-right">Actions</th></tr></thead>
      <tbody class="divide-y divide-slate-200">
        @forelse ($categories as $c)
          <tr>
            <td class="py-2 px-3 font-bold">{{ $c->name }}</td>
            <td class="px-3 font-mono">{{ $c->products_count }}</td>
            <td class="px-3 text-right whitespace-nowrap">
              <a href="{{ route('categories.edit', $c) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-bold">Rename</a>
              <form method="post" action="{{ route('categories.destroy', $c) }}" class="inline" data-confirm="Delete category {{ $c->name }}?">
                @csrf @method('DELETE')
                <button class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold cursor-pointer">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="3" class="py-6 text-center text-slate-500">No categories.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $categories->links() }}
</main>
@endsection
