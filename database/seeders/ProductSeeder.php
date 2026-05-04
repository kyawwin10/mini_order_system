<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Nordic Chair',       'price' => 149.00, 'stock' => 25],
            ['name' => 'Nordic Table',       'price' => 299.00, 'stock' => 10],
            ['name' => 'Nordic Lamp',        'price' => 59.50,  'stock' => 40],
            ['name' => 'Nordic Sofa',        'price' => 899.00, 'stock' => 5],
            ['name' => 'Nordic Bookshelf',   'price' => 199.00, 'stock' => 15],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['name' => $product['name']], $product);
        }
    }
}
