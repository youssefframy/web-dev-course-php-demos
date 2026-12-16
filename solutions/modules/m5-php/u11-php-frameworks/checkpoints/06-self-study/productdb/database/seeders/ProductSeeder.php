<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Add the sample products. updateOrCreate() looks the product up by its
     * code first, so running the seeder twice does not add duplicates.
     */
    public function run(): void
    {
        $products = [
            ['code' => 'SF-i14', 'name' => 'iPhone 14 Pro Max', 'quantity' => 30, 'price' => 1200, 'description' => null],
            ['code' => 'LTOP-FW-16', 'name' => 'Framework Laptop 16"', 'quantity' => 20, 'price' => 2000, 'description' => null],
            ['code' => 'LTOP-MBP2023', 'name' => '2023 MacBook Pro M3', 'quantity' => 15, 'price' => 2700, 'description' => null],
            [
                'code' => 'GCON-SD-01',
                'name' => 'Steam Deck OLED 256GB',
                'quantity' => 20,
                'price' => 479,
                'description' => 'The Steam Deck OLED console, now with a bigger, brighter screen and improved battery life!',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['code' => $product['code']], $product);
        }
    }
}
