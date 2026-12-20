<?php

namespace Database\Seeders;

use App\Models\Expense;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ExpenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $expenseTypes = [
            ['title' => 'Listrik Bulanan', 'amount' => '1 bulan', 'total_price' => 350000, 'note' => 'Pembayaran listrik bulan ini'],
            ['title' => 'Air PDAM', 'amount' => '1 bulan', 'total_price' => 75000, 'note' => 'Pembayaran air bulanan'],
            ['title' => 'Gaji Karyawan', 'amount' => '1 orang', 'total_price' => 2500000, 'note' => 'Gaji kasir bulan ini'],
            ['title' => 'Sewa Tempat', 'amount' => '1 bulan', 'total_price' => 1500000, 'note' => 'Sewa kios bulanan'],
            ['title' => 'Beli Kantong Plastik', 'amount' => '5 pack', 'total_price' => 50000, 'note' => 'Stok kantong plastik'],
            ['title' => 'Service AC', 'amount' => '1 unit', 'total_price' => 150000, 'note' => 'Perawatan AC rutin'],
            ['title' => 'Internet/WiFi', 'amount' => '1 bulan', 'total_price' => 350000, 'note' => 'Langganan internet bulanan'],
            ['title' => 'Transportasi Belanja', 'amount' => '2 kali', 'total_price' => 100000, 'note' => 'Ongkos ambil barang dari supplier'],
            ['title' => 'Perlengkapan Toko', 'amount' => '1 set', 'total_price' => 75000, 'note' => 'Beli struk, pulpen, dll'],
            ['title' => 'Makan Siang Karyawan', 'amount' => '2 porsi', 'total_price' => 30000, 'note' => 'Uang makan harian'],
        ];

        // Create expenses for the last 30 days
        for ($day = 29; $day >= 0; $day--) {
            $date = Carbon::now()->subDays($day);
            
            // Not all days have expenses
            if (rand(0, 2) == 0) {
                continue;
            }

            // 1-2 expenses per day
            $expensesPerDay = rand(1, 2);
            $usedIndexes = [];

            for ($i = 0; $i < $expensesPerDay; $i++) {
                // Pick a random expense type
                do {
                    $index = rand(0, count($expenseTypes) - 1);
                } while (in_array($index, $usedIndexes));
                
                $usedIndexes[] = $index;
                $expense = $expenseTypes[$index];

                // Add some variation to total price
                $variation = rand(-10, 10) / 100; // -10% to +10%
                $totalPrice = round($expense['total_price'] * (1 + $variation), -2); // Round to nearest 100

                Expense::create([
                    'title' => $expense['title'],
                    'amount' => $expense['amount'],
                    'total_price' => $totalPrice,
                    'note' => $expense['note'],
                    'expense_date' => $date->format('Y-m-d'),
                ]);
            }
        }

        // Add some specific dated expenses for today
        Expense::create([
            'title' => 'Beli Es Batu',
            'amount' => '2 pack',
            'total_price' => 25000,
            'note' => 'Es batu untuk kulkas minuman',
            'expense_date' => Carbon::now()->format('Y-m-d'),
        ]);
    }
}
