<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Notification;
use App\Models\User;
use App\Support\StoreContext;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Create a new transaction with items
     */
    public function createTransaction(array $data, User $user): Transaction     
    {
        return DB::transaction(function () use ($data, $user) {
            // Calculate total
            $totalPrice = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Check stock availability
                if ($product->stock < $item['qty']) {
                    throw new \Exception("Stok produk {$product->name} tidak mencukupi. Tersedia: {$product->stock}");                                                          
                }

                $subtotal = $product->price * $item['qty'];
                $totalPrice += $subtotal;

                $items[] = [
                    'product' => $product,
                    'qty' => $item['qty'],
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            $paymentMethod = $this->resolvePaymentMethod((int) $data['payment_method_id']);
            $isReceivable = $paymentMethod->isReceivable();

            // Piutang/kasbon dibayar belakangan, jadi jumlah bayar boleh 0.
            $paidAmount = (float) ($data['paid_amount'] ?? 0);

            if (! $isReceivable && $paidAmount < $totalPrice) {
                throw new \Exception("Jumlah bayar kurang. Total: Rp " . number_format($totalPrice, 0, ',', '.'));
            }

            $changeAmount = $isReceivable ? 0.0 : $paidAmount - $totalPrice;

            $storeId = StoreContext::id() ?? $user->resolveStoreId();

            $transaction = Transaction::create([
                'store_id' => $storeId,
                'invoice_code' => Transaction::generateInvoiceCode(),
                'user_id' => $user->id,
                'total_price' => $totalPrice,
                'payment_method_id' => $paymentMethod->id,
                'payment_method' => $paymentMethod->method_name,
                'payment_status' => $isReceivable ? 'pending' : 'paid',
                'transaction_status' => $isReceivable ? 'pending' : 'completed',
                'paid_at' => $isReceivable ? null : now(),
                'paid_amount' => $isReceivable ? 0 : $paidAmount,
                'change_amount' => $changeAmount,
                'transaction_date' => now(),
            ]);

            // Create transaction details and update stock
            foreach ($items as $item) {
                TransactionDetail::create([
                    'store_id' => $storeId,
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Decrease stock
                $item['product']->decreaseStock($item['qty']);
            }

            // Create notification for New Order to pengelola warung yang sama
            $ownerIds = User::idsForStore($storeId);
            $owners = empty($ownerIds)
                ? User::whereIn('role', ['owner', 'admin'])->get()
                : User::whereIn('id', $ownerIds)->whereIn('role', ['owner', 'kasir'])->get();

            foreach ($owners as $owner) {
                Notification::createNewOrderNotification($owner, $transaction);
            }

            // Notifikasi untuk kasir yang melayani transaksi
            Notification::createTransactionNotification(
                $user,
                $transaction,
                $isReceivable ? 'Dicatat sebagai Piutang' : 'Berhasil'
            );                                                                       
            
            return $transaction->load(['details.product.unit', 'paymentMethod', 'user']);                                                                                    
        });
    }

    /**
     * Ambil metode pembayaran yang valid untuk transaksi.
     */
    private function resolvePaymentMethod(int $paymentMethodId): PaymentMethod
    {
        $paymentMethod = PaymentMethod::find($paymentMethodId);

        if (! $paymentMethod) {
            throw new \Exception('Metode pembayaran tidak ditemukan');
        }

        return $paymentMethod;
    }

    /**
     * Get transaction with filters
     */
    public function getTransactions(array $filters = [], int $perPage = 15)     
    {
        $query = Transaction::with(['store', 'user', 'paymentMethod', 'details.product.unit']);                                                                               
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {     
            $query->byDateRange($filters['date_from'], $filters['date_to']);    
        }

        if (!empty($filters['date'])) {
            $query->whereDate('transaction_date', $filters['date']);
        }

        if (!empty($filters['user_id'])) {
            $query->byUser($filters['user_id']);
        }

        if (!empty($filters['payment_method_id'])) {
            $query->byPaymentMethod($filters['payment_method_id']);
        }

        return $query->orderBy('transaction_date', 'desc')->paginate($perPage); 
    }
}
