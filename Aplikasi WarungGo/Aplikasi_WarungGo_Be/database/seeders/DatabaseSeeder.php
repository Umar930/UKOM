<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // MidtransPaymentMethodSeeder creates methods with Midtrans codes (qris, gopay, etc.)
            // so that the webhook/backfill can resolve the correct payment method name.
            MidtransPaymentMethodSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            // TransactionSeeder::class,
            // ExpenseSeeder::class,
            // NotificationSeeder::class,
        ]);
    }
}
