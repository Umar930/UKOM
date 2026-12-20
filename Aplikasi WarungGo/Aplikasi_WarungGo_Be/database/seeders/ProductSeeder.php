<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            // Makanan
            [
                'category' => 'Makanan',
                'items' => [
                    ['name' => 'Indomie Goreng', 'barcode' => '8996001010115', 'price' => 3500, 'cost_price' => 2800, 'stock' => 100, 'min_stock' => 20],
                    ['name' => 'Indomie Kuah Soto', 'barcode' => '8996001010122', 'price' => 3500, 'cost_price' => 2800, 'stock' => 80, 'min_stock' => 20],
                    ['name' => 'Mie Sedaap Goreng', 'barcode' => '8998866200318', 'price' => 3500, 'cost_price' => 2700, 'stock' => 60, 'min_stock' => 15],
                    ['name' => 'Sarimi Isi 2', 'barcode' => '8996001050111', 'price' => 3000, 'cost_price' => 2400, 'stock' => 50, 'min_stock' => 15],
                ]
            ],
            // Minuman
            [
                'category' => 'Minuman',
                'items' => [
                    ['name' => 'Aqua 600ml', 'barcode' => '8886008101053', 'price' => 4000, 'cost_price' => 3000, 'stock' => 150, 'min_stock' => 30],
                    ['name' => 'Teh Pucuk 350ml', 'barcode' => '8996001301043', 'price' => 5000, 'cost_price' => 3800, 'stock' => 100, 'min_stock' => 25],
                    ['name' => 'Coca Cola 390ml', 'barcode' => '8994319002169', 'price' => 7000, 'cost_price' => 5500, 'stock' => 48, 'min_stock' => 12],
                    ['name' => 'Good Day Cappuccino', 'barcode' => '8991002105010', 'price' => 5000, 'cost_price' => 4000, 'stock' => 60, 'min_stock' => 15],
                    ['name' => 'Sprite 390ml', 'barcode' => '8994319002176', 'price' => 7000, 'cost_price' => 5500, 'stock' => 36, 'min_stock' => 12],
                ]
            ],
            // Snack
            [
                'category' => 'Snack',
                'items' => [
                    ['name' => 'Chitato Original 68g', 'barcode' => '8886013200291', 'price' => 12000, 'cost_price' => 9500, 'stock' => 30, 'min_stock' => 10],
                    ['name' => 'Qtela Singkong 60g', 'barcode' => '8886013200345', 'price' => 10000, 'cost_price' => 8000, 'stock' => 40, 'min_stock' => 10],
                    ['name' => 'Oreo 133g', 'barcode' => '8992760221028', 'price' => 12000, 'cost_price' => 9800, 'stock' => 25, 'min_stock' => 8],
                    ['name' => 'Tango Wafer 176g', 'barcode' => '8992388134007', 'price' => 15000, 'cost_price' => 12000, 'stock' => 20, 'min_stock' => 6],
                ]
            ],
            // Rokok
            [
                'category' => 'Rokok',
                'items' => [
                    ['name' => 'Gudang Garam Surya 12', 'barcode' => '8994572011120', 'price' => 28000, 'cost_price' => 26000, 'stock' => 50, 'min_stock' => 10],
                    ['name' => 'Sampoerna Mild 16', 'barcode' => '8999909108165', 'price' => 32000, 'cost_price' => 30000, 'stock' => 40, 'min_stock' => 10],
                    ['name' => 'Djarum Super 12', 'barcode' => '8991200010123', 'price' => 24000, 'cost_price' => 22000, 'stock' => 35, 'min_stock' => 10],
                    ['name' => 'Marlboro Filter Black', 'barcode' => '8999002100012', 'price' => 35000, 'cost_price' => 33000, 'stock' => 25, 'min_stock' => 8],
                ]
            ],
            // Toiletries
            [
                'category' => 'Toiletries',
                'items' => [
                    ['name' => 'Pepsodent 120g', 'barcode' => '8999999000288', 'price' => 12000, 'cost_price' => 10000, 'stock' => 30, 'min_stock' => 8],
                    ['name' => 'Lifebuoy Sabun Batang', 'barcode' => '8999999018481', 'price' => 4000, 'cost_price' => 3000, 'stock' => 50, 'min_stock' => 15],
                    ['name' => 'Shampoo Clear 170ml', 'barcode' => '8999999536510', 'price' => 25000, 'cost_price' => 21000, 'stock' => 20, 'min_stock' => 6],
                    ['name' => 'Detergen Rinso 800g', 'barcode' => '8999999026486', 'price' => 18000, 'cost_price' => 15000, 'stock' => 25, 'min_stock' => 8],
                ]
            ],
            // Sembako
            [
                'category' => 'Sembako',
                'items' => [
                    ['name' => 'Beras Premium 5kg', 'barcode' => '8888001000001', 'price' => 75000, 'cost_price' => 68000, 'stock' => 20, 'min_stock' => 5],
                    ['name' => 'Minyak Goreng Bimoli 1L', 'barcode' => '8996001450093', 'price' => 32000, 'cost_price' => 28000, 'stock' => 30, 'min_stock' => 8],
                    ['name' => 'Gula Pasir 1kg', 'barcode' => '8888002000002', 'price' => 18000, 'cost_price' => 15000, 'stock' => 40, 'min_stock' => 10],
                    ['name' => 'Telur Ayam 1kg', 'barcode' => '8888003000003', 'price' => 28000, 'cost_price' => 25000, 'stock' => 15, 'min_stock' => 5],
                ]
            ],
            // Frozen Food
            [
                'category' => 'Frozen Food',
                'items' => [
                    ['name' => 'Sosis So Nice 500g', 'barcode' => '8993175550017', 'price' => 35000, 'cost_price' => 30000, 'stock' => 15, 'min_stock' => 5],
                    ['name' => 'Nugget Fiesta 500g', 'barcode' => '8996001355015', 'price' => 45000, 'cost_price' => 38000, 'stock' => 12, 'min_stock' => 4],
                    ['name' => 'Bakso Sapi 500g', 'barcode' => '8993175550024', 'price' => 40000, 'cost_price' => 34000, 'stock' => 10, 'min_stock' => 4],
                ]
            ],
            // Obat-obatan
            [
                'category' => 'Obat-obatan',
                'items' => [
                    ['name' => 'Paracetamol Strip', 'barcode' => '8991001000001', 'price' => 5000, 'cost_price' => 3500, 'stock' => 50, 'min_stock' => 15],
                    ['name' => 'Bodrex Strip', 'barcode' => '8991001000002', 'price' => 6000, 'cost_price' => 4500, 'stock' => 40, 'min_stock' => 12],
                    ['name' => 'Antangin JRG', 'barcode' => '8991001000003', 'price' => 4000, 'cost_price' => 3000, 'stock' => 60, 'min_stock' => 15],
                    ['name' => 'Tolak Angin', 'barcode' => '8991001000004', 'price' => 10000, 'cost_price' => 8000, 'stock' => 30, 'min_stock' => 10],
                ]
            ],
            // Lainnya
            [
                'category' => 'Lainnya',
                'items' => [
                    ['name' => 'Pulsa All Operator 10k', 'barcode' => '0000000010000', 'price' => 12000, 'cost_price' => 10500, 'stock' => 999, 'min_stock' => 100],
                    ['name' => 'Pulsa All Operator 25k', 'barcode' => '0000000025000', 'price' => 27000, 'cost_price' => 25500, 'stock' => 999, 'min_stock' => 100],
                    ['name' => 'Kantong Plastik Kecil', 'barcode' => '0000000000001', 'price' => 500, 'cost_price' => 300, 'stock' => 500, 'min_stock' => 100],
                    ['name' => 'Kantong Plastik Besar', 'barcode' => '0000000000002', 'price' => 1000, 'cost_price' => 600, 'stock' => 400, 'min_stock' => 100],
                ]
            ],
        ];

        foreach ($products as $categoryData) {
            $category = Category::where('name', $categoryData['category'])->first();
            
            if ($category) {
                foreach ($categoryData['items'] as $item) {
                    Product::firstOrCreate(
                        ['barcode' => $item['barcode']],
                        [
                            'category_id' => $category->id,
                            'name' => $item['name'],
                            'price' => $item['price'],
                            'cost_price' => $item['cost_price'],
                            'stock' => $item['stock'],
                            'min_stock' => $item['min_stock'],
                            'image' => null,
                        ]
                    );
                }
            }
        }

        // Add some products with low stock for notification testing
        $snackCategory = Category::where('name', 'Snack')->first();
        if ($snackCategory) {
            Product::firstOrCreate(
                ['barcode' => '8888888888881'],
                [
                    'category_id' => $snackCategory->id,
                    'name' => 'Permen Kaki (Stok Menipis)',
                    'price' => 1000,
                    'cost_price' => 700,
                    'stock' => 5, // Low stock!
                    'min_stock' => 10,
                    'image' => null,
                ]
            );
        }
    }
}
