@extends('layouts.app')
@section('title', 'Users')
@section('content')
<main class="max-w-[1600px] w-full mx-auto p-3 sm:p-5 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-lg font-extrabold">Users <span class="text-sm font-mono text-slate-500">({{ $users->total() }})</span></h2>
    <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold"><i class="fa-solid fa-user-plus mr-1"></i>New User</a>
  </div>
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
      <thead class="bg-slate-900 text-white text-[11px] font-mono uppercase"><tr><th class="py-2.5 px-3">Name</th><th class="px-3">Employee ID</th><th class="px-3">E-mail</th><th class="px-3">Role</th><th class="px-3">Status</th><th class="px-3 text-right">Actions</th></tr></thead>
      <tbody class="divide-y divide-slate-200">
        @foreach ($users as $u)
          <tr class="hover:bg-slate-50">
            <td class="py-2 px-3 font-bold">{{ $u->name }}</td>
            <td class="px-3 font-mono text-xs">{{ $u->employee_id }}</td>
            <td class="px-3 text-xs">{{ $u->email }}</td>
            <td class="px-3 text-xs font-bold">{{ $u->role->label() }}</td>
            <td class="px-3"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $u->is_active ? 'Active' : 'Deactivated' }}</span></td>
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
</main>
@endsection
