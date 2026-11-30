<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Exceptions\PosException;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Sales history ("electronic journal"): track transactions, view receipts, void (admin). */
class SaleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Sale::class);
        $user = $request->user();

        $query = Sale::query()->with(['cashier', 'payment'])->withCount('items')
            ->when(!$user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))        // cashiers: own sales only
            ->when($user->isAdmin() && $request->filled('cashier'), fn ($q) => $q->where('user_id', $request->query('cashier')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('q') && preg_match('/\d+/', (string) $request->query('q'), $m), fn ($q) => $q->where('id', ((int) $m[0]) - 100100));

        $completedTotal = (float) (clone $query)->completed()->sum('total');

        return view('sales.index', [
            'sales' => $query->latest('id')->paginate(12)->withQueryString(),
            'completedTotal' => $completedTotal,
            'cashiers' => $user->isAdmin() ? User::orderBy('name')->get() : collect(),
            'statuses' => SaleStatus::cases(),
        ]);
    }

    public function show(Sale $sale): View
    {
        Gate::authorize('view', $sale);

        return view('sales.show', ['sale' => $sale->load(['items', 'payment', 'cashier', 'voidedBy'])]);
    }

    public function void(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        Gate::authorize('void', $sale);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $sales->voidSale($sale, $request->user(), $data['reason']);
            Toast::add("SALE {$sale->txn_no} VOIDED — STOCK RETURNED", 'warning');
        } catch (PosException $e) {
            Toast::error($e->getMessage());
        }

        return redirect()->route('sales.show', $sale);
    }
}
