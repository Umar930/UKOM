<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Makanan'],
            ['name' => 'Minuman'],
            ['name' => 'Snack'],
            ['name' => 'Rokok'],
            ['name' => 'Toiletries'],
            ['name' => 'Sembako'],
            ['name' => 'Frozen Food'],
            ['name' => 'Obat-obatan'],
            ['name' => 'Lainnya'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate($category);
        }
    }
}
