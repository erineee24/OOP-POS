<?php

namespace Database\Seeders;

use App\Enums\SaleStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Three past sales so the reports and the sales list have something to show. */
class SaleSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::exists()) {
            return;
        }
        $cashier = User::where('email', 'reyes@crc.test')->firstOrFail();
        $today = now()->format('Y-m-d');

        // [time, subtotal, tax, total, tendered, change, [[sku, qty], ...]]
        $history = [
            ['09:42:05', 454.00, 54.48, 508.48, 600.00, 91.52, [['00802', 2], ['00714', 1]]],
            ['11:04:19', 446.00, 53.52, 499.52, 500.00, 0.48, [['00412', 2], ['00501', 1], ['00622', 1]]],
            ['12:18:44', 559.00, 67.08, 626.08, 1000.00, 373.92, [['00610', 1], ['00415', 1], ['4011', 2]]],
        ];

        foreach ($history as [$time, $subtotal, $tax, $total, $tendered, $change, $lines]) {
            $sale = Sale::openFor($cashier, ['subtotal' => $subtotal, 'discount_amount' => 0, 'vat_enabled' => true, 'tax' => $tax, 'total' => $total]);
            $sale->save();

            foreach ($lines as [$sku, $qty]) {
                $p = Product::where('sku', $sku)->firstOrFail();
                SaleItem::create(['sale_id' => $sale->id, 'product_id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'unit_price' => $p->price, 'qty' => $qty, 'line_total' => $p->price * $qty]);
            }
            Payment::create(['sale_id' => $sale->id, 'method' => 'cash', 'amount_due' => $total, 'amount_tendered' => $tendered, 'change_due' => $change, 'status' => 'paid']);

            $sale->transitionTo(SaleStatus::Completed);
            $sale->completed_at = "$today $time";
            $sale->created_at = "$today $time";
            $sale->save();
        }
    }
}
