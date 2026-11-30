<?php

namespace App\Http\Controllers;

use App\Domain\Cart\CartStore;
use App\Exceptions\PosException;
use App\Services\SaleService;
use App\Support\Money;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    /** TENDER / COMPLETE SALE. All rules are enforced in SaleService::checkout(). */
    public function store(Request $request, CartStore $store, SaleService $sales): RedirectResponse
    {
        $request->validate(['reference' => ['nullable', 'string', 'max:40']]);
        $cart = $store->load();

        try {
            $sale = $sales->checkout($request->user(), $cart, ['reference' => $request->input('reference')]);
        } catch (PosException $e) {
            Toast::error($e->getMessage());

            return redirect()->route('pos.index');
        }

        $change = $sale->payment?->change_due ?? 0.0;
        $cart->clear();
        $cart->setLast("COMPLETED {$sale->txn_no} — CHANGE DUE: " . Money::format($change), Money::format($sale->total));
        $store->save($cart);
        Toast::add("SALE COMPLETED ({$sale->txn_no}) — CHANGE: " . Money::format($change), 'scan', 'scan');

        return redirect()->route('pos.index', ['receipt' => $sale->id]);
    }
}