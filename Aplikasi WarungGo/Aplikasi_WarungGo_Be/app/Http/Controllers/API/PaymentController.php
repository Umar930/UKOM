<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    /**
     * POST /api/payments/create
     */
    public function createPayment(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.001',
            'payment_method' => 'nullable|string', // Optional from frontend, handled by Midtrans anyway
        ]);

        try {
            DB::beginTransaction();

            $user = $request->user();
            $invoiceCode = Transaction::generateInvoiceCode();
            $midtransOrderId = $invoiceCode . '-' . time();
            $totalPrice = 0;
            $transactionItems = [];
            $midtransItems = [];

            // Prevent creation if cart empty
            if (count($request->items) === 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cart is empty'
                ], 400);
            }

            // Create Transaction Details Data
            foreach ($request->items as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);

                if (!$product || $product->stock < $item['qty']) {
                    throw new \Exception("Product {$product->name} is out of stock or insufficient.");
                }

                $subtotal = $product->price * $item['qty'];
                $totalPrice += $subtotal;

                $transactionItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'qty' => $item['qty'],
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ];

                // Midtrans requires "quantity" (not "qty") in item_details
                $midtransItems[] = [
                    'id' => $product->id,
                    'price' => (int) $product->price,
                    'quantity' => $item['qty'],
                    'name' => $product->name,
                ];
            }

            $storeId = \App\Support\StoreContext::id() ?? ($user ? $user->resolveStoreId() : null);

            // Create Transaction
            $transaction = Transaction::create([
                'store_id' => $storeId,
                'invoice_code' => $invoiceCode,
                'midtrans_order_id'  => $midtransOrderId,
                'user_id' => $user ? $user->id : null,
                'total_price' => $totalPrice,
                'payment_method' => $request->payment_method ?? 'midtrans',
                'payment_status' => 'pending',
                'transaction_status' => 'pending',
                'transaction_date' => now(),
            ]);

            // Save details
            foreach ($transactionItems as $tItem) {
                $tItem['transaction_id'] = $transaction->id;
                TransactionDetail::create($tItem);
            }

            // Send to Midtrans
            $customer = [
                'first_name' => $user ? $user->name : 'Guest',
                'email' => $user ? $user->email : 'guest@warunggo.local',
                'phone' => $user ? $user->phone : '',
            ];

            $midtransResponse = $this->midtransService->createTransaction($transaction, $midtransItems, $customer);

            if (!$midtransResponse['success']) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to connect to payment gateway',
                    'errors' => $midtransResponse['error'] ?? []
                ], 500);
            }

            // Update Transaction with Token
            $transaction->update([
                'payment_token' => $midtransResponse['snap_token'],
                'payment_url' => $midtransResponse['redirect_url'],
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran online berhasil dibuat',
                'data' => [
                    'invoice' => $transaction->invoice_code,
                    'snap_token' => $transaction->payment_token,
                    'payment_url' => $transaction->payment_url,
                    'redirect_url' => $transaction->payment_url,
                    'payment_status' => $transaction->payment_status,
                    'payment_method' => $transaction->payment_method,
                ],
                'enabled_payment_methods' => PaymentMethod::whereNotNull('code')
                    ->where('code', '!=', 'cash')
                    ->orderByRaw("method_name = 'Cash' ASC, code = 'qris' DESC")
                    ->orderBy('method_name')
                    ->get()
                    ->map(fn($pm) => new \App\Http\Resources\PaymentMethodResource($pm)),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create Payment Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/payments/status/{invoice}
     */
    public function getPaymentStatus($invoice)
    {
        $transaction = Transaction::where('invoice_code', $invoice)->first();

        if (!$transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaction not found'
            ], 404);
        }

        return response()->json([
            'invoice' => $transaction->invoice_code,
            'payment_status' => $transaction->payment_status,
            'transaction' => $transaction->load('details', 'payment')
        ]);
    }

    /**
     * Resolve the PaymentMethod model and name from a Midtrans payment_type + payload.
     *
     * @param string $paymentType
     * @param array  $payload
     * @return array{id: int|null, name: string}
     */
    private function resolvePaymentMethod(string $paymentType, array $payload): array
    {
        $paymentCode = $paymentType;

        // Map Midtrans payment_type -> WarungGo payment method code
        if ($paymentType === 'bank_transfer' && isset($payload['va_numbers'][0]['bank'])) {
            $paymentCode = strtolower($payload['va_numbers'][0]['bank']) . '_va';
        } elseif ($paymentType === 'bank_transfer' && isset($payload['permata_va_number'])) {
            $paymentCode = 'permata_va';
        } elseif ($paymentType === 'cstore' && isset($payload['store'])) {
            $paymentCode = strtolower($payload['store']);
        } elseif ($paymentType === 'echannel') {
            // Mandiri VA -> seeder uses 'echannel' as the code
            $paymentCode = 'echannel';
        } elseif ($paymentType === 'qris') {
            $paymentCode = 'qris';
        } elseif ($paymentType === 'credit_card') {
            $paymentCode = 'credit_card';
        } elseif ($paymentType === 'akulaku') {
            $paymentCode = 'akulaku';
        }

        $paymentMethod = PaymentMethod::where('code', $paymentCode)->first();

        if ($paymentMethod) {
            return [
                'id' => $paymentMethod->id,
                'name' => $paymentMethod->method_name,
            ];
        }

        // Fallback: derive a readable name from the code
        $fallbackName = ucwords(str_replace(['_', '-'], ' ', $paymentCode));
        return [
            'id' => null,
            'name' => $fallbackName,
        ];
    }

    /**
     * POST /api/payments/webhook
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();

        // Simpan notifikasi ke log
        Log::info('Midtrans Webhook Received: ', $payload);

        // Verifikasi Signature Key untuk keamanan
        if (!$this->midtransService->verifyWebhookSignature($payload)) {
            Log::warning('Midtrans Webhook Invalid Signature');
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transactionStatus = $payload['transaction_status'];
        $orderId = $payload['order_id'];
        $fraudStatus = $payload['fraud_status'] ?? '';
        $paymentType = $payload['payment_type'] ?? '';

        $transaction = Transaction::where('midtrans_order_id', $orderId)
            ->orWhere('invoice_code', $orderId)
            ->first();

        // Penting: Kembalikan 200 meskipun tidak ketemu agar di-stop retry dari Midtrans
        if (!$transaction) {
            Log::warning("Transaction not found for Order ID: {$orderId}");
            return response()->json(['message' => 'Transaction not found'], 200);
        }

        DB::beginTransaction();

        try {
            // Save to payments table (webhook tidak punya konteks toko,
            // jadi store_id diambil dari transaksinya).
            Payment::updateOrCreate(
                ['midtrans_order_id' => $orderId],
                [
                    'store_id' => $transaction->store_id,
                    'transaction_id' => $transaction->id,
                    'gross_amount' => $payload['gross_amount'],
                    'payment_type' => $paymentType,
                    'transaction_time' => $payload['transaction_time'] ?? null,
                    'transaction_status' => $transactionStatus,
                    'fraud_status' => $fraudStatus,
                    'settlement_time' => $payload['settlement_time'] ?? null,
                    'raw_response' => $payload,
                ]
            );

            // Tentukan status yang sesuai dengan kebutuhan sistem
            $paymentStatus = 'pending';
            $mainTransactionStatus = 'pending';

            if ($transactionStatus == 'capture') {
                if ($paymentType == 'credit_card') {
                    if ($fraudStatus == 'challenge') {
                        $paymentStatus = 'pending';
                    } else {
                        $paymentStatus = 'paid';
                        $mainTransactionStatus = 'completed';
                    }
                }
            } else if ($transactionStatus == 'settlement') {
                $paymentStatus = 'paid';
                $mainTransactionStatus = 'completed';
            } else if ($transactionStatus == 'cancel' || $transactionStatus == 'deny' || $transactionStatus == 'expire') {
                $paymentStatus = 'failed';
                $mainTransactionStatus = 'canceled';
            } else if ($transactionStatus == 'pending') {
                $paymentStatus = 'pending';
                $mainTransactionStatus = 'pending';
            }

            // Jika sebelumnya belum dibayar, update paid_at dan kurangi stock
            if ($paymentStatus == 'paid' && $transaction->payment_status != 'paid') {
                foreach ($transaction->details as $detail) {
                    if ($detail->product) {
                        $detail->product->decrement('stock', $detail->qty);
                    }
                }
                $transaction->paid_at = now();
                $transaction->paid_amount = $transaction->total_price;
                $transaction->midtrans_order_id = $orderId;

                // Set payment method data based on the webhook payload correctly (for Laporan Keuangan mapping)
                $resolved = $this->resolvePaymentMethod($paymentType, $payload);
                if ($resolved['id']) {
                    $transaction->payment_method_id = $resolved['id'];
                }
                $transaction->payment_method = $resolved['name'];
            }

            $transaction->payment_status = $paymentStatus;

            // Jaga transaction_status supaya menyesuaikan rules internal (completed/canceled)
            // agar sesuai flow aplikasi kasir
            $transaction->transaction_status = $mainTransactionStatus;

            $oldPaymentStatus = $transaction->getOriginal('payment_status');
            $transaction->save();

            // Create notification if status changed and it's a final state
            if ($oldPaymentStatus !== $paymentStatus && in_array($paymentStatus, ['paid', 'failed'])) {
                $statusLabel = $paymentStatus === 'paid' ? 'Berhasil' : ($paymentStatus === 'failed' && $transactionStatus === 'cancel' ? 'Dibatalkan' : 'Gagal');
                // Notify pengelola warung yang sama saja
                $ownerIds = User::idsForStore($transaction->store_id);
                $owners = empty($ownerIds)
                    ? User::whereIn('role', ['owner', 'admin'])->get()
                    : User::whereIn('id', $ownerIds)->whereIn('role', ['owner', 'kasir'])->get();

                foreach ($owners as $owner) {
                    \App\Models\Notification::createTransactionNotification($owner, $transaction, $statusLabel);
                }
            }

            DB::commit();

            // Pastikan kembalikan status HTTP 200 OK
            return response()->json(['message' => 'Webhook handled successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Webhook Handling Error: ' . $e->getMessage());
            // Tetap berikan HTTP 200 apabila kita ingin Midtrans tidak menembak ulang karena logical error internal (atau bisa pakai 500 kalau anda memang ingin diget-retry Midtrans)
            return response()->json(['message' => 'Internal server error', 'error' => $e->getMessage()], 500);
        }
    }
}
