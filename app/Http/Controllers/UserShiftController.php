<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StaffShift;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserShiftController extends Controller
{
    public function logs(Request $request): View
    {
        $userId = $request->query('user_id', '');
        $status = $request->query('status', '');
        $dateFrom = $request->query('from', '');
        $dateTo = $request->query('to', '');

        $baseQuery = StaffShift::query()
            ->with('user')
            ->when($userId !== '', fn ($q) => $q->where('user_id', $userId))
            ->when($status === 'active', fn ($q) => $q->whereNull('clocked_out_at'))
            ->when($status === 'closed', fn ($q) => $q->whereNotNull('clocked_out_at'))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('clocked_in_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('clocked_in_at', '<=', $dateTo));

        $summary = [
            'total_shifts' => (clone $baseQuery)->count(),
            'active_shifts' => (clone $baseQuery)->whereNull('clocked_out_at')->count(),
            'completed_shifts' => (clone $baseQuery)->whereNotNull('clocked_out_at')->count(),
        ];

        $logs = $baseQuery->latest('clocked_in_at')->paginate(20)->withQueryString();

        $logs->getCollection()->transform(function (StaffShift $shift) {
            $salesQuery = Sale::query()
                ->where('user_id', $shift->user_id)
                ->where('created_at', '>=', $shift->clocked_in_at)
                ->when($shift->clocked_out_at, fn ($q) => $q->where('created_at', '<=', $shift->clocked_out_at));

            $shift->sales_count = (clone $salesQuery)->count();
            $shift->sales_total = (clone $salesQuery)->sum('total');

            return $shift;
        });

        $staffList = User::orderBy('name')->get(['id', 'name', 'employee_id']);

        return view('users.shift-logs', compact('logs', 'summary', 'staffList', 'userId', 'status', 'dateFrom', 'dateTo'));
    }

    public function clockIn(Request $request, User $user): RedirectResponse
    {
        if (! $user->is_active) {
            Toast::error("{$user->name} is deactivated and cannot start a shift.");

            return back();
        }

        if ($user->activeShift) {
            Toast::error("{$user->name} is already clocked in.");

            return back();
        }

        $validated = $request->validate([
            'register_no' => ['nullable', 'string', 'max:40'],
            'opening_cash' => ['nullable', 'numeric', 'min:0'],
        ]);

        StaffShift::create([
            'user_id' => $user->id,
            'register_no' => $validated['register_no'] ?: config('pos.register_name', 'REGISTER #01'),
            'opening_cash' => $validated['opening_cash'] ?? 0,
            'clocked_in_at' => now(),
        ]);

        Toast::add("{$user->name} CLOCKED IN", 'scan', 'scan');

        return back();
    }

    public function clockOut(Request $request, User $user): RedirectResponse
    {
        $shift = $user->activeShift;
        if (! $shift) {
            Toast::error("{$user->name} has no active shift.");

            return back();
        }

        $validated = $request->validate([
            'closing_cash' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $shift->update([
            'closing_cash' => $validated['closing_cash'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'clocked_out_at' => now(),
        ]);

        Toast::add("{$user->name} CLOCKED OUT", 'scan', 'scan');

        return back();
    }
}