<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paymentMethods = [
            ['method_name' => 'Cash', 'code' => 'cash'],
            ['method_name' => 'QRIS', 'code' => 'qris'],
            ['method_name' => 'E-Wallet', 'code' => 'ewallet'],
            ['method_name' => 'Transfer Bank', 'code' => 'transfer'],
            ['method_name' => 'Kartu Debit', 'code' => 'debit'],
            ['method_name' => 'Piutang / Kasbon', 'code' => 'receivable'],
        ];

        foreach ($paymentMethods as $method) {
            PaymentMethod::firstOrCreate(['method_name' => $method['method_name']], $method);
        }
    }
}
