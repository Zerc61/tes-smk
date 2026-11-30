<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        DB::table('categories')->insert([
            [
                'name' => 'Minuman',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Makanan Ringan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'ATK',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
