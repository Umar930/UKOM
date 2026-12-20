<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Expense;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get dashboard summary
     */
    public function getDashboardSummary(): array
    {
        $today = today();

        // Today's sales
        $todaySales = Transaction::today()->sum('total_price');
        $todayTransactions = Transaction::today()->count();

        // Today's expenses
        $todayExpenses = Expense::today()->sum('total_price');

        // Ringkasan bulan berjalan (dipakai dashboard & profil aplikasi)
        $monthSales = Transaction::thisMonth()->sum('total_price');
        $monthTransactions = Transaction::thisMonth()->count();
        $monthExpenses = Expense::thisMonth()->sum('total_price');
        $monthProfit = $monthSales - $this->calculateMonthlyCostOfGoods() - $monthExpenses;

        // Calculate profit
        $todayProfit = $this->calculateDailyProfit($today);

        // Low stock products
        $lowStockProducts = Product::lowStock()->count();

        // Recent transactions
        $recentTransactions = Transaction::with(['store', 'user', 'paymentMethod'])
            ->today()
            ->orderBy('transaction_date', 'desc')
            ->limit(5)
            ->get();

        // Best selling products today
        $bestSellingToday = TransactionDetail::select('product_id', DB::raw('SUM(qty) as total_qty'))
            ->whereHas('transaction', function ($query) {
                $query->today();
            })
            ->groupBy('product_id')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->with('product')
            ->get();

        // Trend penjualan 7 hari terakhir (termasuk hari tanpa transaksi, nilainya 0)
        $trendStart = Carbon::today()->subDays(6)->startOfDay();
        $trendEnd = Carbon::today()->endOfDay();

        $trendRows = Transaction::query()
            ->whereBetween('transaction_date', [$trendStart, $trendEnd])
            ->whereNotIn('transaction_status', ['canceled', 'cancelled', 'failed', 'expired'])
            ->selectRaw('DATE(transaction_date) as trx_date, SUM(total_price) as total_sales, COUNT(*) as total_transactions')
            ->groupBy('trx_date')
            ->get()
            ->keyBy('trx_date');

        $weeklyTrend = [];
        for ($i = 0; $i < 7; $i++) {
            $day = Carbon::today()->subDays(6 - $i);
            $key = $day->toDateString();
            $row = $trendRows->get($key);

            $weeklyTrend[] = [
                'date' => $key,
                'day_name' => $this->shortDayName($day),
                'sales' => (float) ($row->total_sales ?? 0),
                'transactions' => (int) ($row->total_transactions ?? 0),
            ];
        }

        return [
            'today_sales' => $todaySales,
            'today_transactions' => $todayTransactions,
            'today_expenses' => $todayExpenses,
            'today_profit' => $todayProfit,
            'month_sales' => $monthSales,
            'month_transactions' => $monthTransactions,
            'month_expenses' => $monthExpenses,
            'month_profit' => $monthProfit,
            'low_stock_count' => $lowStockProducts,
            'recent_transactions' => $recentTransactions,
            'best_selling_products' => $bestSellingToday,
            'weekly_trend' => $weeklyTrend,
            'weekly_total_sales' => (float) collect($weeklyTrend)->sum('sales'),
        ];
    }

    /**
     * Nama hari singkat berbahasa Indonesia, mis. "Sen", "Sel", "Rab".
     */
    private function shortDayName(Carbon $date): string
    {
        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        try {
            return $date->copy()->locale('id')->isoFormat('ddd');
        } catch (\Throwable $e) {
            return $names[$date->dayOfWeek] ?? $date->format('D');
        }
    }

    /**
     * Get sales report
     */
    public function getSalesReport(string $period = 'daily', ?string $startDate = null, ?string $endDate = null): array
    {
        $query = Transaction::query();

        switch ($period) {
            case 'daily':
                $query->today();
                break;
            case 'weekly':
                $query->thisWeek();
                break;
            case 'monthly':
                $query->thisMonth();
                break;
            case 'custom':
                if ($startDate && $endDate) {
                    $query->byDateRange($startDate, $endDate);
                }
                break;
        }

        $transactions = $query->get();

        $totalSales = $transactions->sum('total_price');
        $totalTransactions = $transactions->count();
        $averageTransaction = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;

        // Sales by payment method
        $salesByPaymentMethod = Transaction::query()
            ->when($period === 'daily', fn($q) => $q->today())
            ->when($period === 'weekly', fn($q) => $q->thisWeek())
            ->when($period === 'monthly', fn($q) => $q->thisMonth())
            ->when($period === 'custom' && $startDate && $endDate, fn($q) => $q->byDateRange($startDate, $endDate))
            ->select('payment_method_id', DB::raw('SUM(total_price) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_method_id')
            ->with('paymentMethod')
            ->get();

        // Daily breakdown for the period
        $dailyBreakdown = Transaction::query()
            ->when($period === 'daily', fn($q) => $q->today())
            ->when($period === 'weekly', fn($q) => $q->thisWeek())
            ->when($period === 'monthly', fn($q) => $q->thisMonth())
            ->when($period === 'custom' && $startDate && $endDate, fn($q) => $q->byDateRange($startDate, $endDate))
            ->select(DB::raw('DATE(transaction_date) as date'), DB::raw('SUM(total_price) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw('DATE(transaction_date)'))
            ->orderBy('date')
            ->get();

        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_sales' => $totalSales,
            'total_transactions' => $totalTransactions,
            'average_transaction' => $averageTransaction,
            'sales_by_payment_method' => $salesByPaymentMethod,
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    /**
     * Get expense report
     */
    public function getExpenseReport(string $period = 'daily', ?string $startDate = null, ?string $endDate = null): array
    {
        $query = Expense::query();

        switch ($period) {
            case 'daily':
                $query->today();
                break;
            case 'weekly':
                $query->thisWeek();
                break;
            case 'monthly':
                $query->thisMonth();
                break;
            case 'custom':
                if ($startDate && $endDate) {
                    $query->byDateRange($startDate, $endDate);
                }
                break;
        }

        $expenses = $query->get();

        $totalExpenses = $expenses->sum('total_price');
        $expenseCount = $expenses->count();

        // Daily breakdown
        $dailyBreakdown = Expense::query()
            ->when($period === 'daily', fn($q) => $q->today())
            ->when($period === 'weekly', fn($q) => $q->thisWeek())
            ->when($period === 'monthly', fn($q) => $q->thisMonth())
            ->when($period === 'custom' && $startDate && $endDate, fn($q) => $q->byDateRange($startDate, $endDate))
            ->select(DB::raw('DATE(expense_date) as date'), DB::raw('SUM(total_price) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw('DATE(expense_date)'))
            ->orderBy('date')
            ->get();

        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_expenses' => $totalExpenses,
            'expense_count' => $expenseCount,
            'expenses' => $expenses,
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    /**
     * Get profit report
     */
    public function getProfitReport(string $period = 'daily', ?string $startDate = null, ?string $endDate = null): array
    {
        $salesReport = $this->getSalesReport($period, $startDate, $endDate);
        $expenseReport = $this->getExpenseReport($period, $startDate, $endDate);

        // Calculate cost of goods sold
        $costOfGoodsSold = $this->calculateCostOfGoodsSold($period, $startDate, $endDate);

        $grossProfit = $salesReport['total_sales'] - $costOfGoodsSold;
        $netProfit = $grossProfit - $expenseReport['total_expenses'];
        $profitMargin = $salesReport['total_sales'] > 0 
            ? ($netProfit / $salesReport['total_sales']) * 100 
            : 0;

        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_sales' => $salesReport['total_sales'],
            'cost_of_goods_sold' => $costOfGoodsSold,
            'gross_profit' => $grossProfit,
            'total_expenses' => $expenseReport['total_expenses'],
            'net_profit' => $netProfit,
            'profit_margin' => round($profitMargin, 2),
        ];
    }

    /**
     * Calculate cost of goods sold
     */
    private function calculateCostOfGoodsSold(string $period, ?string $startDate = null, ?string $endDate = null): float
    {
        $query = TransactionDetail::whereHas('transaction', function ($q) use ($period, $startDate, $endDate) {
            switch ($period) {
                case 'daily':
                    $q->today();
                    break;
                case 'weekly':
                    $q->thisWeek();
                    break;
                case 'monthly':
                    $q->thisMonth();
                    break;
                case 'custom':
                    if ($startDate && $endDate) {
                        $q->byDateRange($startDate, $endDate);
                    }
                    break;
            }
        })->with('product');

        $details = $query->get();

        return $details->sum(function ($detail) {
            return $detail->product->cost_price * $detail->qty;
        });
    }

    /**
     * Total harga modal (COGS) seluruh transaksi bulan berjalan.
     */
    private function calculateMonthlyCostOfGoods(): float
    {
        return TransactionDetail::whereHas('transaction', function ($query) {
            $query->thisMonth();
        })
            ->with('product')
            ->get()
            ->sum(function ($detail) {
                return (float) ($detail->product->cost_price ?? 0) * $detail->qty;
            });
    }

    /**
     * Calculate daily profit
     */
    private function calculateDailyProfit($date): float
    {
        $sales = Transaction::whereDate('transaction_date', $date)->sum('total_price');
        $expenses = Expense::whereDate('expense_date', $date)->sum('total_price');

        // Cost of goods sold
        $cogs = TransactionDetail::whereHas('transaction', function ($q) use ($date) {
            $q->whereDate('transaction_date', $date);
        })->with('product')->get()->sum(function ($detail) {
            return $detail->product->cost_price * $detail->qty;
        });

        return $sales - $cogs - $expenses;
    }
}
