<?php

namespace App\Http\Controllers;

use App\Domain\Cart\Cart;
use App\Domain\Cart\CartStore;
use App\Domain\Discount\DiscountFactory;
use App\Domain\Payment\PaymentMethodFactory;
use App\Exceptions\PosException;
use App\Models\Product;
use App\Support\Money;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** One small method per register button. Each loads the Cart, changes it, saves it, and goes back. */
class CartController extends Controller
{
    public function __construct(private CartStore $store)
    {
    }

    private function done(Cart $cart): RedirectResponse
    {
        $this->store->save($cart);

        return redirect()->route('pos.index');
    }

    /** Quick-key button. */
    public function add(Product $product): RedirectResponse
    {
        return $this->addToCart($product, 'ADDED');
    }

    /** SCAN / PLU LOOKUP: the cashier scans a barcode or types a PLU/SKU code and presses Enter. */
    public function scan(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:40']]);
        $code = trim((string) ($data['code'] ?? ''));

        if ($code === '') {
            return redirect()->route('pos.index');
        }

        $product = Product::findByCode($code);
        if (!$product) {
            Toast::error("UNKNOWN ITEM CODE: {$code}");

            return redirect()->route('pos.index');
        }

        return $this->addToCart($product, 'SCANNED');
    }

    private function addToCart(Product $product, string $verb): RedirectResponse
    {
        $cart = $this->store->load();
        $label = "[{$product->sku}] {$product->name}";

        if (!$product->is_active || $product->availableFor($cart) <= 0) {
            Toast::error("OUT OF STOCK: {$product->name} [{$product->sku}]");

            return $this->done($cart);
        }

        $cart->add($product->id);
        $cart->setLast("$label ({$product->unit})", Money::format($product->price));
        Toast::ok("{$verb}: $label — " . Money::format($product->price));

        return $this->done($cart);
    }

    public function adjust(Product $product, int $delta): RedirectResponse
    {
        $cart = $this->store->load();
        if ($cart->qty($product->id) === 0) {
            return $this->done($cart);
        }

        $newQty = $cart->qty($product->id) + $delta;
        if ($newQty <= 0) {
            return $this->removeLine($product);
        }
        if ($delta > 0 && $product->availableFor($cart) <= 0) {
            Toast::warn('INSUFFICIENT SHELF STOCK FOR ADDITIONAL UNIT');
        } else {
            $cart->setQuantity($product->id, $newQty);
            Toast::add('', 'scan', 'scan');   // beep only
        }

        return $this->done($cart);
    }

    public function removeLine(Product $product): RedirectResponse
    {
        $cart = $this->store->load();
        $cart->remove($product->id);
        Toast::add("VOID LINE: [{$product->sku}] {$product->name}", 'warning');

        return $this->done($cart);
    }

    public function voidTransaction(): RedirectResponse
    {
        $cart = $this->store->load();
        if (!$cart->isEmpty()) {
            $cart->clear();
            $cart->setLast('*** TRANSACTION VOIDED BY OPERATOR ***', Money::format(0));
            Toast::add('ACTIVE TRANSACTION VOIDED', 'warning');
        }

        return $this->done($cart);
    }

    public function numpad(string $key): RedirectResponse
    {
        $cart = $this->store->load();
        $cart->press($key);

        return $this->done($cart);
    }

    public function tender(string $amount): RedirectResponse
    {
        $cart = $this->store->load();
        if ($amount === 'EXACT') {
            $prices = Product::query()->whereIn('id', $cart->productIds())->pluck('price', 'id')->map(fn ($p) => (float) $p)->all();
            $cart->setTender($cart->totals($prices, (float) config('pos.vat_rate'))['total']);
        } else {
            $cart->setTender((float) $amount);
        }

        return $this->done($cart);
    }

    public function toggleVat(Request $request): RedirectResponse
    {
        $cart = $this->store->load();
        $cart->setVat($request->boolean('vat'));

        return $this->done($cart);
    }

    public function setDiscount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);

        $cart = $this->store->load();
        $prices = Product::query()->whereIn('id', $cart->productIds())->pluck('price', 'id')->map(fn ($p) => (float) $p)->all();
        $subtotal = $cart->totals($prices, 0.0)['subtotal'];

        try {
            $discount = DiscountFactory::make($data['type'], (float) $data['value']);   // validates the value
            $discount->assertApplicableTo($subtotal);                                    // validates against the subtotal
            $cart->applyDiscount($discount);
            Toast::ok('DISCOUNT APPLIED: ' . $discount->label());
        } catch (PosException $e) {
            Toast::error($e->getMessage());
        }

        return $this->done($cart);
    }

    public function clearDiscount(): RedirectResponse
    {
        $cart = $this->store->load();
        $cart->applyDiscount(null);
        Toast::add('DISCOUNT REMOVED', 'warning');

        return $this->done($cart);
    }

    public function paymentMethod(string $method, PaymentMethodFactory $factory): RedirectResponse
    {
        $cart = $this->store->load();
        try {
            $cart->setPaymentMethod($factory->make($method)->code());
        } catch (PosException $e) {
            Toast::error($e->getMessage());
        }

        return $this->done($cart);
    }
}
