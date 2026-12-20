<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Units;

class UnitsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            // Satuan Timbang / Curah (is_decimal = true)
            ['name' => 'Kilogram', 'symbol' => 'kg', 'is_decimal' => true],
            ['name' => 'Gram', 'symbol' => 'g', 'is_decimal' => true],
            ['name' => 'Liter', 'symbol' => 'L', 'is_decimal' => true],
            ['name' => 'Mililiter', 'symbol' => 'ml', 'is_decimal' => true],

            // Satuan Kemasan / Ketengan (is_decimal = false)
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_decimal' => false],
            ['name' => 'Sachet', 'symbol' => 'sachet', 'is_decimal' => false],
            ['name' => 'Bungkus', 'symbol' => 'bungkus', 'is_decimal' => false],
            ['name' => 'Batang', 'symbol' => 'batang', 'is_decimal' => false],
            ['name' => 'Strip', 'symbol' => 'strip', 'is_decimal' => false],
            ['name' => 'Pack', 'symbol' => 'pack', 'is_decimal' => false],
            ['name' => 'Botol', 'symbol' => 'botol', 'is_decimal' => false],
            ['name' => 'Renceng', 'symbol' => 'renceng', 'is_decimal' => false],
        ];

        foreach ($units as $unit) {
            Units::updateOrCreate(['symbol' => $unit['symbol']], $unit);
        }
    }
}
