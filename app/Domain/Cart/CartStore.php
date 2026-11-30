<?php

namespace App\Domain\Cart;

/** Keeps the Cart in the user's session between requests. */
class CartStore
{
    private const KEY = 'cart';

    public function load(): Cart
    {
        $data = session()->get(self::KEY);

        return is_array($data) ? Cart::fromArray($data) : new Cart();
    }

    public function save(Cart $cart): void
    {
        session()->put(self::KEY, $cart->toArray());
    }
}
