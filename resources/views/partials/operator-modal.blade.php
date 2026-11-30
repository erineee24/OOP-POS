  <!-- CHANGE OPERATOR (opened with ?modal=operator) -->
  @php($closeTo = request()->fullUrlWithQuery(['modal' => null]))
  <div data-modal class="fixed inset-0 z-50 no-print" aria-modal="true" role="dialog">
    <a href="{{ $closeTo }}" data-modal-close aria-label="Close" class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs"></a>
    <div class="fixed inset-0 z-10 flex items-center justify-center p-4 pointer-events-none">
      <div class="pointer-events-auto bg-white w-full max-w-sm rounded-xl shadow-2xl border border-slate-300 overflow-hidden">
        <div class="px-4 py-3 bg-slate-900 text-white border-b-4 border-emerald-500 flex items-center justify-between">
          <span class="font-extrabold text-sm"><i class="fa-solid fa-user-gear text-emerald-400 mr-2"></i>CHANGE OPERATOR</span>
          <a href="{{ $closeTo }}" aria-label="Close" class="w-7 h-7 rounded bg-slate-800 hover:bg-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark text-xs"></i></a>
        </div>
        <form method="post" action="{{ route('pos.operator') }}" class="p-5 space-y-3">
          @csrf
          <p class="text-xs text-slate-600">
            Current operator: <strong class="text-slate-900">{{ auth()->user()->operatorLabel() }}</strong>.
            The next operator signs in with their <strong>employee ID (or e-mail)</strong> and password.
            A sale in progress must be finished or voided first.
          </p>
          <div>
            <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1" for="op_login">Employee ID / E-mail</label>
            <input id="op_login" name="login" type="text" required autocomplete="off" autofocus data-keep-focus
              class="w-full px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm focus:outline-none focus:border-emerald-600" />
          </div>
          <div>
            <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1" for="op_password">Password</label>
            <input id="op_password" name="password" type="password" required autocomplete="off"
              class="w-full px-3 py-2 border-2 border-slate-800 rounded-lg font-mono text-sm focus:outline-none focus:border-emerald-600" />
          </div>
          @error('login')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
          <div class="flex justify-end gap-2 pt-1">
            <a href="{{ $closeTo }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">SWITCH OPERATOR</button>
          </div>
        </form>
      </div>
    </div>
  </div>
