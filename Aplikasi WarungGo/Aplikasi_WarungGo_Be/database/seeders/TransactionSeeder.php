<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Product;
use App\Models\User;
use App\Models\PaymentMethod;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kasir = User::where('role', 'kasir')->first();
        $admin = User::where('role', 'admin')->first();
        $cash = PaymentMethod::where('method_name', 'Cash')->first();
        $qris = PaymentMethod::where('method_name', 'QRIS')->first();
        $products = Product::take(10)->get();

        if (!$kasir || !$cash || $products->isEmpty()) {
            return;
        }

        // Create sample transactions for the last 7 days
        for ($day = 6; $day >= 0; $day--) {
            $date = Carbon::now()->subDays($day);
            $transactionsPerDay = rand(3, 8);

            for ($i = 0; $i < $transactionsPerDay; $i++) {
                // Select random products for this transaction
                $selectedProducts = $products->random(rand(1, 4));
                $totalPrice = 0;
                $details = [];

                foreach ($selectedProducts as $product) {
                    $qty = rand(1, 3);
                    $subtotal = $product->price * $qty;
                    $totalPrice += $subtotal;

                    $details[] = [
                        'product_id' => $product->id,
                        'qty' => $qty,
                        'price' => $product->price,
                        'subtotal' => $subtotal,
                    ];
                }

                // Determine payment
                $paymentMethod = rand(0, 1) ? $cash : ($qris ?? $cash);
                $paidAmount = $paymentMethod->method_name === 'Cash' 
                    ? ceil($totalPrice / 1000) * 1000 + (rand(0, 2) * 5000)
                    : $totalPrice;
                $changeAmount = max(0, $paidAmount - $totalPrice);

                // Create transaction
                $transaction = Transaction::create([
                    'invoice_code' => Transaction::generateInvoiceCode(),
                    'user_id' => rand(0, 1) && $admin ? $admin->id : $kasir->id,
                    'total_price' => $totalPrice,
                    'payment_method_id' => $paymentMethod->id,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                    'transaction_date' => $date->copy()->addHours(rand(8, 21))->addMinutes(rand(0, 59)),
                ]);

                // Create transaction details
                foreach ($details as $detail) {
                    TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $detail['product_id'],
                        'qty' => $detail['qty'],
                        'price' => $detail['price'],
                        'subtotal' => $detail['subtotal'],
                    ]);
                }
            }
        }
    }
}
