<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $categories = DB::table('categories')
            ->pluck('id', 'name');

        DB::table('products')->insert([
            [
                'category_id' => $categories['Minuman'],
                'name' => 'Air Mineral Botol 600ml',
                'sku' => 'PRD-001',
                'purchase_price' => 2500,
                'selling_price' => 4000,
                'stock' => 50,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category_id' => $categories['Minuman'],
                'name' => 'Kopi Susu Kaleng 240ml',
                'sku' => 'PRD-002',
                'purchase_price' => 6000,
                'selling_price' => 8500,
                'stock' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category_id' => $categories['Makanan Ringan'],
                'name' => 'Roti Coklat Kemasan',
                'sku' => 'PRD-003',
                'purchase_price' => 4500,
                'selling_price' => 7000,
                'stock' => 40,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category_id' => $categories['Makanan Ringan'],
                'name' => 'Keripik Kentang Original',
                'sku' => 'PRD-004',
                'purchase_price' => 7500,
                'selling_price' => 11000,
                'stock' => 25,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category_id' => $categories['ATK'],
                'name' => 'Pulpen Hitam Gel',
                'sku' => 'PRD-005',
                'purchase_price' => 2000,
                'selling_price' => 3500,
                'stock' => 60,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
