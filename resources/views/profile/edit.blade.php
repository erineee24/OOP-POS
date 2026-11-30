@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
<main class="max-w-xl w-full mx-auto p-3 sm:p-5 space-y-4">
  <h2 class="text-lg font-extrabold">My Profile</h2>
  @include('partials.errors')
  <div class="text-xs bg-white border border-slate-300 rounded-xl p-3 flex gap-6 font-mono">
    <span>Role: <strong>{{ $user->role->label() }}</strong></span>
    <span>Employee ID: <strong>{{ $user->employee_id ?? '—' }}</strong></span>
  </div>
  <form method="post" action="{{ route('profile.update') }}" class="bg-white border border-slate-300 rounded-xl p-5 space-y-4">
    @csrf @method('PUT')
    <label class="block text-xs font-extrabold uppercase text-slate-600">Name
      <input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <label class="block text-xs font-extrabold uppercase text-slate-600">E-mail
      <input name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm normal-case" /></label>
    <div class="border-t border-slate-200 pt-4 space-y-3">
      <div class="text-xs font-extrabold uppercase text-slate-600">Change password (optional)</div>
      <input name="current_password" type="password" placeholder="Current password" autocomplete="current-password" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
      <input name="password" type="password" placeholder="New password (min 8)" autocomplete="new-password" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
      <input name="password_confirmation" type="password" placeholder="Confirm new password" autocomplete="new-password" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
    </div>
    <div class="flex justify-end"><button class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Save</button></div>
  </form>
</main>
@endsection
