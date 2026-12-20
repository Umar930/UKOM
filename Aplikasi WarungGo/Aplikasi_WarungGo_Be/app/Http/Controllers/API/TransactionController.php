<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends BaseController
{
    public function __construct(
        private TransactionService $transactionService
    ) {}

    /**
     * Get all transactions
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        $filters = [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'date' => $request->input('date'),
            'user_id' => $request->input('user_id'),
            'payment_method_id' => $request->input('payment_method_id'),
        ];

        $transactions = $this->transactionService->getTransactions($filters, $perPage);

        return $this->successResponse($transactions);
    }

    /**
     * Create transaction (POS)
     * 
     * @param StoreTransactionRequest $request
     * @return JsonResponse
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->createTransaction(
                $request->validated(),
                $request->user()
            );

            return $this->createdResponse($transaction, 'Transaksi berhasil dibuat');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Lunasi transaksi piutang / kasbon.
     *
     * Status transaksi piutang sengaja tetap pending sejak dibuat. Endpoint ini
     * mengubahnya menjadi lunas (paid + completed) saat pelanggan membayar.
     */
    public function settle(Transaction $transaction): JsonResponse
    {
        if ($denied = $this->ensureSameStore($transaction)) {
            return $denied;
        }

        if ($transaction->payment_status === 'paid' || $transaction->transaction_status === 'completed') {
            return $this->errorResponse('Transaksi ini sudah lunas', 400);
        }

        $isReceivable = $transaction->paymentMethod?->isReceivable() ?? false;

        if (! $isReceivable) {
            return $this->errorResponse('Hanya transaksi piutang / kasbon yang dapat dilunasi manual', 400);
        }

        $transaction = DB::transaction(function () use ($transaction) {
            $transaction->update([
                'payment_status' => 'paid',
                'transaction_status' => 'completed',
                'paid_at' => now(),
                'paid_amount' => $transaction->total_price,
                'change_amount' => 0,
            ]);

            $recipientIds = User::idsForStore(StoreContext::id() ?? $transaction->store_id);

            if (! empty($recipientIds)) {
                foreach (User::whereIn('id', $recipientIds)->get() as $notifiedUser) {
                    Notification::createTransactionNotification($notifiedUser, $transaction, 'Lunas');
                }
            }

            return $transaction;
        });

        return $this->successResponse(
            $transaction->fresh()->load(['details.product.unit', 'paymentMethod', 'user']),
            'Piutang berhasil dilunasi'
        );
    }

    /**
     * Get transaction detail by invoice code
     *
     * Dipakai aplikasi setelah pembayaran online selesai agar struk menampilkan
     * kode invoice & metode pembayaran yang benar dari database.
     *
     * @param string $invoice
     * @return JsonResponse
     */
    public function showByInvoice(string $invoice): JsonResponse
    {
        // Global scope toko otomatis membatasi ke transaksi warung user yang login.
        $transaction = Transaction::where('invoice_code', $invoice)->first();

        if (!$transaction) {
            return $this->notFoundResponse('Transaksi tidak ditemukan');
        }

        return $this->successResponse(
            $transaction->load(['store', 'user', 'paymentMethod', 'details.product.unit'])
        );
    }

    /**
     * Get transaction detail
     * 
     * @param Transaction $transaction
     * @return JsonResponse
     */
    public function show(Transaction $transaction): JsonResponse
    {
        if ($denied = $this->ensureSameStore($transaction)) {
            return $denied;
        }

        return $this->successResponse(
            $transaction->load(['store', 'user', 'paymentMethod', 'details.product.unit'])
        );
    }

    /**
     * Get today's transactions
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function today(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        $transactions = Transaction::with(['store', 'user', 'paymentMethod'])
            ->today()
            ->orderBy('transaction_date', 'desc')
            ->paginate($perPage);

        return $this->successResponse($transactions);
    }

    /**
     * Get my transactions (for kasir)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function myTransactions(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        $transactions = Transaction::with(['store', 'paymentMethod'])
            ->byUser($request->user()->id)
            ->orderBy('transaction_date', 'desc')
            ->paginate($perPage);

        return $this->successResponse($transactions);
    }
}
