<?php

namespace App\Http\Controllers;

use App\Models\StaffShift;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    /** Sign in with e-mail OR employee ID. Deactivated accounts are refused. */
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $field = str_contains($data['login'], '@') ? 'email' : 'employee_id';

        if (!Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'is_active' => true])) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Invalid credentials, or the account is deactivated.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if ($user && Schema::hasTable('staff_shifts') && !$user->activeShift) {
            StaffShift::create([
                'user_id' => $user->id,
                'register_no' => config('pos.register_name', 'REGISTER #01'),
                'opening_cash' => 0,
                'clocked_in_at' => now(),
            ]);
        }

        $audit->record('auth.login', $user->name . ' signed in');

        return redirect()->intended(route('pos.index'));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        if ($user && Schema::hasTable('staff_shifts') && $user->activeShift) {
            $user->activeShift->update([
                'clocked_out_at' => now(),
                'notes' => 'Auto-closed on sign out',
            ]);
        }

        $audit->record('auth.logout', $user->name . ' signed out');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}