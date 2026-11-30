<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@crc.test')->first();

        // [sku, name, unit, category, price, stock]
        $rows = [
            ['4011', 'Bananas (Cavendish)', '1 kg', 'Produce', 75.00, 28],
            ['4133', 'Gala Apples (4-Pack)', 'Pack', 'Produce', 138.00, 16],
            ['00412', 'Fresh Whole Milk 1L', '1L', 'Dairy & Eggs', 96.00, 20],
            ['00415', 'Large Brown Eggs (12ct)', 'Tray', 'Dairy & Eggs', 124.00, 4],
            ['00419', 'Sharp Cheddar Cheese', '200g', 'Dairy & Eggs', 145.00, 11],
            ['00501', 'White Sandwich Bread', '600g', 'Bakery', 65.00, 14],
            ['00508', 'Classic Pandesal (10pc)', 'Bag', 'Bakery', 42.00, 3],
            ['00610', 'Jasmine White Rice 5kg', '5kg', 'Pantry', 285.00, 15],
            ['00622', 'Roast Ground Coffee', '250g', 'Pantry', 189.00, 9],
            ['00635', 'Tuna Flakes in Oil', '180g', 'Pantry', 44.50, 32],
            ['00701', 'Purified Bottled Water', '1.5L', 'Beverages', 32.00, 0],
            ['00714', '100% Pure Orange Juice', '1L', 'Beverages', 118.00, 13],
            ['00802', 'Boneless Chicken Breast', '500g', 'Meat & Deli', 168.00, 10],
            ['00815', 'Smoked Honey Ham Slices', '250g', 'Meat & Deli', 152.00, 4],
        ];

        foreach ($rows as [$sku, $name, $unit, $categoryName, $price, $stock]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);
            $product = Product::firstOrNew(['sku' => $sku]);
            $product->fill(['category_id' => $category->id, 'name' => $name, 'unit' => $unit, 'price' => $price, 'reorder_level' => 5, 'is_active' => true]);

            if (!$product->exists) {
                $product->save();
                if ($stock > 0) {
                    $product->increaseStock($stock);
                    $product->save();
                    StockMovement::create(['product_id' => $product->id, 'user_id' => $admin?->id, 'type' => StockMovement::INITIAL, 'quantity' => $stock, 'stock_after' => $stock, 'note' => 'Opening stock']);
                }
            } else {
                $product->save();
            }
        }
    }
}
