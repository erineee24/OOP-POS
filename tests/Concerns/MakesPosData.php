<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;

trait MakesPosData
{
    protected function makeUser(Role $role = Role::Cashier, array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create($extra + [
            'name' => "User $n",
            'email' => "user{$n}@test.local",
            'employee_id' => (string) (50000 + $n),
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    protected function makeProduct(int $stock = 10, float $price = 100.0, array $extra = []): Product
    {
        static $n = 0;
        $n++;
        $category = Category::firstOrCreate(['name' => 'General']);

        $product = new Product($extra + [
            'category_id' => $category->id,
            'sku' => 'SKU' . $n,
            'name' => "Product $n",
            'unit' => 'pc',
            'price' => $price,
            'reorder_level' => 5,
            'is_active' => true,
        ]);
        $product->save();
        if ($stock > 0) {                  // increaseStock() refuses 0, and a new product already starts at 0
            $product->increaseStock($stock);   // stock is not mass-assignable on purpose
            $product->save();
        }

        return $product;
    }
}
