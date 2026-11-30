<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign in — {{ config('pos.store_name') }} POS</title>
  @include('partials.head-assets')
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4 font-sans antialiased">
  <div class="w-full max-w-sm bg-white rounded-xl shadow-2xl border border-slate-300 overflow-hidden">
    <div class="px-5 py-4 bg-slate-900 text-white border-b-4 border-emerald-500 flex items-center gap-3">
      <div class="w-10 h-10 rounded-lg bg-emerald-600 flex items-center justify-center"><i class="fa-solid fa-cash-register"></i></div>
      <div>
        <h1 class="font-extrabold">{{ config('pos.store_name') }} POS</h1>
        <p class="text-[11px] font-mono text-slate-300">{{ config('pos.register_name') }} &bull; {{ config('pos.branch_name') }}</p>
      </div>
    </div>
    <form method="post" action="{{ route('login.store') }}" class="p-5 space-y-4">
      @csrf
      <div>
        <label for="login" class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">Employee ID or E-mail</label>
        <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
          class="w-full px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm focus:outline-none focus:border-emerald-600" />
      </div>
      <div>
        <label for="password" class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
          class="w-full px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm focus:outline-none focus:border-emerald-600" />
      </div>
      @if ($errors->any())
        <p class="text-xs font-semibold text-rose-600">{{ $errors->first() }}</p>
      @endif
      <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm cursor-pointer">SIGN IN</button>
    </form>
  </div>
</body>
</html>
