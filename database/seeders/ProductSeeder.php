<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Flash Sale Products (السيناريو الرئيسي)
        Product::create([
            'name' => 'iPhone 15 Pro - Flash Sale',
            'description' => 'Limited stock! Black Friday special offer',
            'price' => 999.99,
            'initial_stock' => 1000,
            'current_stock' => 1000,
            'is_flash_sale' => true,
            'flash_sale_starts_at' => now(),
            'flash_sale_ends_at' => now()->addMinutes(60),
        ]);

        Product::create([
            'name' => 'Samsung Galaxy S24 - Flash Sale',
            'description' => 'Hot deal! Only 500 pieces available',
            'price' => 799.99,
            'initial_stock' => 500,
            'current_stock' => 500,
            'is_flash_sale' => true,
            'flash_sale_starts_at' => now(),
            'flash_sale_ends_at' => now()->addMinutes(60),
        ]);

        Product::create([
            'name' => 'MacBook Pro M3 - Flash Sale',
            'description' => 'Best price ever! Limited quantity',
            'price' => 1999.99,
            'initial_stock' => 200,
            'current_stock' => 200,
            'is_flash_sale' => true,
            'flash_sale_starts_at' => now(),
            'flash_sale_ends_at' => now()->addMinutes(60),
        ]);

        // منتجات عادية (للمقارنة)
        Product::create([
            'name' => 'Regular Product - Headphones',
            'description' => 'Standard inventory product',
            'price' => 149.99,
            'initial_stock' => 10000,
            'current_stock' => 10000,
            'is_flash_sale' => false,
        ]);
    }
}
