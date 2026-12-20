<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Notification;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show dashboard.
     *
     * Admin pusat mendapat dashboard platform (KPI user/warung/kategori/
     * satuan/metode pembayaran), sedangkan owner mendapat dashboard
     * operasional warungnya.
     */
    public function index(Request $request)
    {
        if ($request->user() && $request->user()->role === \App\Models\User::ROLE_ADMIN) {
            return app(AdminDashboardController::class)->index($request);
        }

        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();
        $startOfMonth = Carbon::now()->startOfMonth();

        // KPI Stats
        $stats = [
            'today_revenue' => Transaction::whereDate('transaction_date', $today)->sum('total_price'),
            'week_revenue' => Transaction::whereBetween('transaction_date', [$startOfWeek, Carbon::now()])->sum('total_price'),
            'month_revenue' => Transaction::whereBetween('transaction_date', [$startOfMonth, Carbon::now()])->sum('total_price'),
            'today_transactions' => Transaction::whereDate('transaction_date', $today)->count(),
            'total_products' => Product::count(),
            'low_stock_count' => Product::whereColumn('stock', '<=', 'min_stock')->count(),
        ];

        // Calculate changes
        $yesterdayRevenue = Transaction::whereDate('transaction_date', Carbon::yesterday())->sum('total_price');
        $stats['revenue_change'] = $yesterdayRevenue > 0 
            ? round((($stats['today_revenue'] - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
            : 0;

        $yesterdayTransactions = Transaction::whereDate('transaction_date', Carbon::yesterday())->count();
        $stats['transactions_change'] = $yesterdayTransactions > 0 
            ? round((($stats['today_transactions'] - $yesterdayTransactions) / $yesterdayTransactions) * 100, 1)
            : 0;

        // Sales trend (7 days)
        $startDate = Carbon::today()->subDays(6)->startOfDay();
        $endDate = Carbon::today()->endOfDay();

        $rawSales = Transaction::select(
                DB::raw('DATE(transaction_date) as date'),
                DB::raw('SUM(total_price) as total')
            )
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(transaction_date)'))
            ->pluck('total', 'date')
            ->toArray();

        $salesTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $formattedDate = $date->format('Y-m-d');
            
            $salesTrend[] = [
                'date' => $date->format('D'),
                'full_date' => $date->format('d M'),
                'total' => $rawSales[$formattedDate] ?? 0,
            ];
        }

        // Best selling products
        $storeId = StoreContext::id();

        $bestProducts = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->when($storeId !== null, fn ($q) => $q->where('transaction_details.store_id', $storeId))
            ->where(function ($q) {
                $q->whereNull('transactions.transaction_status')
                    ->orWhereNotIn('transactions.transaction_status', ['canceled', 'cancelled', 'failed', 'expired']);
            })
            ->whereBetween('transactions.transaction_date', [$startOfMonth, Carbon::now()])
            ->select(
                'products.id',
                'products.name',
                'products.price',
                'products.image',
                'units.symbol as unit_symbol',
                'units.is_decimal as unit_is_decimal',
                DB::raw('SUM(transaction_details.qty) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.price', 'products.image', 'units.symbol', 'units.is_decimal')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // Recent transactions
        $recentTransactions = Transaction::with(['user', 'paymentMethod'])
            ->orderByDesc('transaction_date')
            ->limit(10)
            ->get();

        // Low stock products
        $lowStockProducts = Product::with('category')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get();

        return view('pages.dashboard', compact(
            'stats',
            'salesTrend',
            'bestProducts',
            'recentTransactions',
            'lowStockProducts'
        ));
    }
}
