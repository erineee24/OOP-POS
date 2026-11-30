@extends('layouts.app')
@section('title', $user->exists ? 'Edit User' : 'New User')
@section('content')
<main class="max-w-3xl w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">{{ $user->exists ? 'Edit User' : 'New User' }}</h2>
  @include('partials.errors')
  @php($self = $user->exists && $user->id === auth()->id())
  <form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="bg-white border border-slate-300 rounded-xl p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <label class="block text-xs font-extrabold uppercase text-slate-600">Full name
      <input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Employee / operator ID
      <input name="employee_id" value="{{ old('employee_id', $user->employee_id) }}" maxlength="20" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">E-mail
      <input name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Role
      <select name="role" @disabled($self) class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case">
        @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach
      </select>
      @if ($self)<input type="hidden" name="role" value="admin" />@endif</label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Password {{ $user->exists ? '(leave blank to keep)' : '' }}
      <input name="password" type="password" @required(!$user->exists) autocomplete="new-password" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">Confirm password
      <input name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" /></label>
    <label class="flex items-center gap-2 text-sm font-bold sm:col-span-2">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) @disabled($self) class="rounded" /> Active (can sign in)
      @if ($self)<span class="text-xs font-normal text-slate-500">— you cannot deactivate or demote yourself</span>@endif
    </label>
    <div class="sm:col-span-2 flex justify-end gap-2">
      <a href="{{ route('users.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold">Cancel</a>
      <button class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Save</button>
    </div>
  </form>
</main>
@endsection
