<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Product;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionController extends Controller
{
    /**
     * Show transactions page
     */
    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'paymentMethod', 'details.product.unit']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('invoice_code', 'like', "%{$search}%");
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        // Filter by payment method
        if ($request->filled('payment_method')) {
            $query->where('payment_method_id', $request->payment_method);
        }

        $transactions = $query->orderByDesc('transaction_date')->paginate(15)->withQueryString();
        $paymentMethods = PaymentMethod::orderBy('method_name')->get();

        // Store info for receipt header (warung tempat user bernaung)
        $storeId = StoreContext::id();
        $store = $storeId ? Store::find($storeId) : null;
        $storeName = $store ? $store->store_name : 'WarungGo';
        $storeAddress = $store ? $store->address : null;
        $storePhone = $store ? $store->phone : null;

        // Stats
        $today = Carbon::today();
        $stats = [
            'today_count' => Transaction::whereDate('transaction_date', $today)->count(),
            'today_total' => Transaction::whereDate('transaction_date', $today)->sum('total_price'),
            'month_total' => Transaction::whereMonth('transaction_date', Carbon::now()->month)
                ->whereYear('transaction_date', Carbon::now()->year)
                ->sum('total_price'),
        ];

        return view('pages.transactions', compact('transactions', 'paymentMethods', 'stats', 'storeName', 'storeAddress', 'storePhone'));
    }

    /**
     * Show transaction detail
     */
    public function show(Transaction $transaction)
    {
        if (! $transaction->belongsToStoreId(StoreContext::id())) {
            abort(404, 'Transaksi tidak ditemukan pada warung Anda');
        }

        $transaction->load(['user', 'paymentMethod', 'details.product.unit']);

        return response()->json($transaction);
    }

    /**
     * Store new transaction (POS)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.001',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'paid_amount' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $totalPrice = 0;
            $details = [];

            // Calculate total and prepare details
            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Check stock
                if ($product->stock < $item['qty']) {
                    throw new \Exception("Stok {$product->name} tidak cukup. Tersedia: {$product->stock}");
                }

                $subtotal = $product->price * $item['qty'];
                $totalPrice += $subtotal;

                $details[] = [
                    'product_id' => $product->id,
                    'qty' => $item['qty'],
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ];

                // Decrease stock
                $product->decrement('stock', $item['qty']);
            }

            $paymentMethod = \App\Models\PaymentMethod::find($validated['payment_method_id']);
            $isReceivable = $paymentMethod?->isReceivable() ?? false;

            // Check paid amount (piutang boleh 0 karena dibayar belakangan)
            if (! $isReceivable && $validated['paid_amount'] < $totalPrice) {
                throw new \Exception('Jumlah pembayaran kurang dari total belanja');
            }

            // Create transaction: bukan piutang -> lunas & completed.
            $transaction = Transaction::create([
                'invoice_code' => Transaction::generateInvoiceCode(),
                'user_id' => auth()->id(),
                'total_price' => $totalPrice,
                'payment_method_id' => $validated['payment_method_id'],
                'payment_method' => $paymentMethod?->method_name,
                'payment_status' => $isReceivable ? 'pending' : 'paid',
                'transaction_status' => $isReceivable ? 'pending' : 'completed',
                'paid_at' => $isReceivable ? null : now(),
                'paid_amount' => $isReceivable ? 0 : $validated['paid_amount'],
                'change_amount' => $isReceivable ? 0 : $validated['paid_amount'] - $totalPrice,
                'transaction_date' => now(),
            ]);

            // Create transaction details
            foreach ($details as $detail) {
                $transaction->details()->create($detail);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil!',
                'data' => $transaction->load(['details.product', 'paymentMethod']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
