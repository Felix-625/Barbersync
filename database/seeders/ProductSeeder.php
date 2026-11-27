<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'BarberSync Classic Matte Pomade 100g',
                'price' => 450.00,
                'stock_qty' => 18,
                'reorder_level' => 5,
            ],
            [
                'name' => 'High-Shine Water-Based Pomade 120g',
                'price' => 520.00,
                'stock_qty' => 12,
                'reorder_level' => 5,
            ],
            [
                'name' => 'Organic Cedarwood Beard Oil 50ml',
                'price' => 380.00,
                'stock_qty' => 3, // low stock!
                'reorder_level' => 5,
            ],
            [
                'name' => 'Cooling Menthol Aftershave Splash 150ml',
                'price' => 320.00,
                'stock_qty' => 15,
                'reorder_level' => 4,
            ],
            [
                'name' => 'Sea Salt Texture Spray 200ml',
                'price' => 420.00,
                'stock_qty' => 0, // out of stock!
                'reorder_level' => 6,
            ],
            [
                'name' => 'Carbon Fiber Styling Barber Comb',
                'price' => 250.00,
                'stock_qty' => 25,
                'reorder_level' => 8,
            ],
        ];

        foreach ($products as $data) {
            Product::query()->updateOrCreate(['name' => $data['name']], $data);
        }
    }
}
