<?php

namespace App\Domain\Cart;

use App\Domain\Discount\Discount;
use App\Domain\Discount\DiscountFactory;
use App\Support\Money;

/**
 * The active (not yet paid) transaction.
 *
 * All state is private. The outside world can only change it through the
 * methods below, which keep it valid (e.g. quantity can never go below 1,
 * the tender buffer can only hold digits). CartStore saves it in the session.
 */
final class Cart
{
    /** @var array<int,int> productId => qty, in scan order */
    private array $lines = [];

    /** Digits typed on the keypad, read as centavos ("1050" = ₱10.50). */
    private string $tenderBuffer = '';

    private bool $vatEnabled = true;

    private ?Discount $discount = null;

    private string $paymentMethod = 'cash';

    private string $lastText = 'Waiting for item scan or PLU key entry...';

    private string $lastPrice = '--';

    // ----- line items -----

    /** @return array<int,int> */
    public function lines(): array
    {
        return $this->lines;
    }

    /** @return int[] */
    public function productIds(): array
    {
        return array_keys($this->lines);
    }

    public function qty(int $productId): int
    {
        return $this->lines[$productId] ?? 0;
    }

    public function isEmpty(): bool
    {
        return count($this->lines) === 0;
    }

    public function unitCount(): int
    {
        return array_sum($this->lines);
    }

    public function add(int $productId): void
    {
        $this->lines[$productId] = $this->qty($productId) + 1;
    }

    /** Setting a quantity of 0 or less removes the line. */
    public function setQuantity(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            $this->remove($productId);

            return;
        }
        if (isset($this->lines[$productId])) {
            $this->lines[$productId] = $qty;
        }
    }

    public function remove(int $productId): void
    {
        unset($this->lines[$productId]);
    }

    /** Empty the register and reset the tender. The VAT setting stays. */
    public function clear(): void
    {
        $this->lines = [];
        $this->tenderBuffer = '';
        $this->discount = null;
        $this->paymentMethod = 'cash';
    }

    // ----- tender keypad -----

    public function tenderBuffer(): string
    {
        return $this->tenderBuffer;
    }

    public function tenderedAmount(): float
    {
        return $this->tenderBuffer === '' ? 0.0 : ((int) $this->tenderBuffer) / 100;
    }

    /** The amount the customer handed over; nothing typed means the exact total. */
    public function tenderedOrExact(float $total): float
    {
        return $this->tenderBuffer === '' || $this->tenderedAmount() == 0 ? $total : $this->tenderedAmount();
    }

    /** One key press: a digit, "00", "BACK" or "CLEAR". Anything else is ignored. */
    public function press(string $key): void
    {
        if ($key === 'CLEAR') {
            $this->tenderBuffer = '';
        } elseif ($key === 'BACK') {
            $this->tenderBuffer = substr($this->tenderBuffer, 0, -1);
        } elseif (preg_match('/^(\d|00)$/', $key) && strlen($this->tenderBuffer) < 9) {
            $this->tenderBuffer .= $key;
        }
    }

    public function setTender(float $amount): void
    {
        $this->tenderBuffer = (string) max(0, Money::cents($amount));
    }

    // ----- VAT, discount, payment method -----

    public function vatEnabled(): bool
    {
        return $this->vatEnabled;
    }

    public function setVat(bool $on): void
    {
        $this->vatEnabled = $on;
    }

    public function discount(): ?Discount
    {
        return $this->discount;
    }

    public function applyDiscount(?Discount $discount): void
    {
        $this->discount = $discount;
    }

    public function paymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(string $code): void
    {
        $this->paymentMethod = $code;
        if ($code !== 'cash') {
            $this->tenderBuffer = '';   // electronic payments charge the exact total
        }
    }

    // ----- "last item" banner -----

    public function setLast(string $text, string $price): void
    {
        $this->lastText = $text;
        $this->lastPrice = $price;
    }

    /** @return array{text:string, price:string} */
    public function last(): array
    {
        return ['text' => $this->lastText, 'price' => $this->lastPrice];
    }

    // ----- totals -----

    /**
     * @param  array<int,float>  $prices  productId => unit price (read from the database by the caller)
     * @return array{units:int, subtotal:float, discount:float, tax:float, total:float}
     */
    public function totals(array $prices, float $vatRate): array
    {
        $subtotal = 0.0;
        $units = 0;
        foreach ($this->lines as $productId => $qty) {
            if (!isset($prices[$productId])) {
                continue;
            }
            $subtotal += $prices[$productId] * $qty;
            $units += $qty;
        }
        $subtotal = Money::round($subtotal);
        $discount = $this->discount?->amountFor($subtotal) ?? 0.0;
        $taxable = Money::round($subtotal - $discount);
        $tax = $this->vatEnabled ? Money::round($taxable * $vatRate) : 0.0;

        return [
            'units' => $units,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => Money::round($taxable + $tax),
        ];
    }

    /**
     * What the tender panel should show.
     *
     * @return array{state:string, change:float, canTender:bool}
     *   state: empty | exact | short | change | noncash
     */
    public function tenderStatus(float $total): array
    {
        if ($this->isEmpty()) {
            return ['state' => 'empty', 'change' => 0.0, 'canTender' => false];
        }
        if ($this->paymentMethod !== 'cash') {
            return ['state' => 'noncash', 'change' => 0.0, 'canTender' => true];
        }
        $cash = $this->tenderedAmount();
        if ($cash == 0 && $this->tenderBuffer === '') {
            return ['state' => 'exact', 'change' => 0.0, 'canTender' => true];
        }
        if (Money::cents($cash) < Money::cents($total)) {
            return ['state' => 'short', 'change' => Money::round($total - $cash), 'canTender' => false];
        }

        return ['state' => 'change', 'change' => Money::round($cash - $total), 'canTender' => true];
    }

    // ----- session (de)serialisation -----

    public function toArray(): array
    {
        return [
            'lines' => $this->lines,
            'buffer' => $this->tenderBuffer,
            'vat' => $this->vatEnabled,
            'discount' => $this->discount ? ['type' => $this->discount->type(), 'value' => $this->discount->value()] : null,
            'method' => $this->paymentMethod,
            'last_text' => $this->lastText,
            'last_price' => $this->lastPrice,
        ];
    }

    public static function fromArray(array $data): self
    {
        $cart = new self();
        foreach (($data['lines'] ?? []) as $productId => $qty) {
            if ((int) $qty > 0) {
                $cart->lines[(int) $productId] = (int) $qty;
            }
        }
        $cart->tenderBuffer = preg_replace('/\D/', '', (string) ($data['buffer'] ?? '')) ?? '';
        $cart->vatEnabled = (bool) ($data['vat'] ?? true);
        $cart->paymentMethod = (string) ($data['method'] ?? 'cash');
        $cart->lastText = (string) ($data['last_text'] ?? $cart->lastText);
        $cart->lastPrice = (string) ($data['last_price'] ?? $cart->lastPrice);
        if (!empty($data['discount'])) {
            $cart->discount = DiscountFactory::make($data['discount']['type'], (float) $data['discount']['value']);
        }

        return $cart;
    }
}
