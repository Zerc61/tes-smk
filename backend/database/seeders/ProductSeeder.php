<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIds = Category::query()->pluck('id', 'name');

        $products = [
            [
                'category' => 'Minuman',
                'name' => 'Air Mineral Botol 600ml',
                'sku' => 'PRD-001',
                'image' => 'image/prd-001.jpg',
                'purchase_price' => 2500,
                'selling_price' => 4000,
                'stock' => 50,
            ],
            [
                'category' => 'Minuman',
                'name' => 'Kopi Susu Kaleng 240ml',
                'sku' => 'PRD-002',
                'image' => 'image/prd-002.jpg',
                'purchase_price' => 6000,
                'selling_price' => 8500,
                'stock' => 30,
            ],
            [
                'category' => 'Makanan Ringan',
                'name' => 'Roti Coklat Kemasan',
                'sku' => 'PRD-003',
                'image' => 'image/prd-003.jpg',
                'purchase_price' => 4500,
                'selling_price' => 7000,
                'stock' => 40,
            ],
            [
                'category' => 'Makanan Ringan',
                'name' => 'Keripik Kentang Original',
                'sku' => 'PRD-004',
                'image' => 'image/prd-004.jpg',
                'purchase_price' => 7500,
                'selling_price' => 11000,
                'stock' => 25,
            ],
            [
                'category' => 'ATK',
                'name' => 'Pulpen Hitam Gel',
                'sku' => 'PRD-005',
                'image' => 'image/prd-005.jpg',
                'purchase_price' => 2000,
                'selling_price' => 3500,
                'stock' => 60,
            ],
        ];

        foreach ($products as $product) {
            $existingProduct = Product::firstOrCreate(
                ['sku' => $product['sku']],
                [
                    'category_id' => $categoryIds[$product['category']],
                    'name' => $product['name'],
                    'image' => $product['image'],
                    'purchase_price' => $product['purchase_price'],
                    'selling_price' => $product['selling_price'],
                    'stock' => $product['stock'],
                ]
            );

            if (blank($existingProduct->image)) {
                $existingProduct->update(['image' => $product['image']]);
            }
        }
    }
}
