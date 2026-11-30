<?php

namespace App\Services;

use App\Domain\Cart\Cart;
use App\Domain\Payment\PaymentMethodFactory;
use App\Enums\SaleStatus;
use App\Exceptions\PosException;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The end-to-end business transaction:
 *   Cart --checkout()--> Sale (Pending -> Completed) + Payment + stock deducted
 *   Sale --voidSale()--> Sale (Completed -> Voided)   + stock returned
 *
 * Everything inside checkout()/voidSale() happens in ONE database transaction:
 * if any rule fails, nothing is saved.
 */
class SaleService
{
    public function __construct(
        private PaymentMethodFactory $payments,
        private AuditLogger $audit,
    ) {
    }

    /**
     * @param  array{reference?:string}  $details  extra payment input (GCash / card reference)
     *
     * @throws PosException  (InsufficientStockException, InvalidPaymentException, InvalidDiscountException, ...)
     */
    public function checkout(User $cashier, Cart $cart, array $details = []): Sale
    {
        try {
            return DB::transaction(fn () => $this->process($cashier, $cart, $details));
        } catch (PosException $e) {
            // The transaction rolled back, but the attempt itself is worth recording.
            $this->audit->record('sale.rejected', 'Checkout rejected: ' . $e->getMessage(), null, [], ['lines' => $cart->lines()], $cashier);
            throw $e;
        }
    }

    private function process(User $cashier, Cart $cart, array $details): Sale
    {
        if ($cart->isEmpty()) {
            throw new PosException('THE TRANSACTION IS EMPTY');
        }

        // Lock the product rows so two registers cannot sell the same last unit.
        $products = Product::query()->whereIn('id', $cart->productIds())->lockForUpdate()->get()->keyBy('id');
        foreach ($cart->lines() as $productId => $qty) {
            $product = $products->get($productId);
            if (!$product || !$product->is_active) {
                throw new PosException('AN ITEM IN THIS SALE IS NO LONGER AVAILABLE — VOID THE LINE AND TRY AGAIN');
            }
        }

        $prices = $products->map(fn (Product $p) => $p->price)->all();
        $totals = $cart->totals($prices, (float) config('pos.vat_rate'));
        $cart->discount()?->assertApplicableTo($totals['subtotal']);

        // Polymorphism: we only know the interface, not which payment method it is.
        $method = $this->payments->make($cart->paymentMethod());
        $result = $method->processPayment($totals['total'], [
            'tendered' => $cart->tenderedOrExact($totals['total']),
            'reference' => $details['reference'] ?? null,
        ]);

        $sale = Sale::openFor($cashier, [
            'subtotal' => $totals['subtotal'],
            'discount_type' => $cart->discount()?->type(),
            'discount_value' => $cart->discount()?->value(),
            'discount_amount' => $totals['discount'],
            'vat_enabled' => $cart->vatEnabled(),
            'tax' => $totals['tax'],
            'total' => $totals['total'],
        ]);
        $sale->save();

        foreach ($cart->lines() as $productId => $qty) {
            $product = $products->get($productId);
            $product->decreaseStock($qty);     // throws if there is not enough stock
            $product->save();

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'unit_price' => $product->price,
                'qty' => $qty,
                'line_total' => round($product->price * $qty, 2),
            ]);
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $cashier->id,
                'sale_id' => $sale->id,
                'type' => StockMovement::SALE,
                'quantity' => -$qty,
                'stock_after' => $product->stock,
                'note' => $sale->txn_no,
            ]);
        }

        Payment::create([
            'sale_id' => $sale->id,
            'method' => $result->method,
            'amount_due' => $result->amountDue,
            'amount_tendered' => $result->amountTendered,
            'change_due' => $result->change,
            'reference' => $result->reference,
            'status' => 'paid',
        ]);

        $sale->transitionTo(SaleStatus::Completed)->save();

        $this->audit->record(
            'sale.completed',
            "Sale {$sale->txn_no} completed — " . \App\Support\Money::format($sale->total) . " via {$method->label()}",
            $sale,
            [],
            ['total' => $sale->total, 'items' => $cart->unitCount(), 'method' => $result->method],
            $cashier,
        );

        return $sale->load('items', 'payment', 'cashier');
    }

    /** Controlled cancellation of a completed sale (managers only — see SalePolicy). */
    public function voidSale(Sale $sale, User $by, string $reason): Sale
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new PosException('A REASON IS REQUIRED TO VOID A SALE');
        }

        return DB::transaction(function () use ($sale, $by, $reason) {
            $locked = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $locked->transitionTo(SaleStatus::Voided);   // throws unless the sale is Completed
            $locked->voided_by = $by->id;
            $locked->void_reason = mb_substr($reason, 0, 255);
            $locked->save();

            foreach ($locked->items as $item) {
                $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);
                if (!$product) {
                    continue;
                }
                $product->increaseStock($item->qty);
                $product->save();
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $by->id,
                    'sale_id' => $locked->id,
                    'type' => StockMovement::VOID_RETURN,
                    'quantity' => $item->qty,
                    'stock_after' => $product->stock,
                    'note' => "Void of {$locked->txn_no}",
                ]);
            }

            $locked->payment?->update(['status' => 'refunded']);

            $this->audit->record(
                'sale.voided',
                "Sale {$locked->txn_no} voided: {$locked->void_reason}",
                $locked,
                ['status' => SaleStatus::Completed->value],
                ['status' => SaleStatus::Voided->value],
                $by,
            );

            return $locked;
        });
    }
}
