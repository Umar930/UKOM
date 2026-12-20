<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Product;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Show reports page
     */
    public function index(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        // Set date range based on period
        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
        } else {
            switch ($period) {
                case 'today':
                    $start = Carbon::today();
                    $end = Carbon::today()->endOfDay();
                    break;
                case 'week':
                    $start = Carbon::now()->startOfWeek();
                    $end = Carbon::now()->endOfWeek();
                    break;
                case 'month':
                default:
                    $start = Carbon::now()->startOfMonth();
                    $end = Carbon::now()->endOfMonth();
                    break;
                case 'year':
                    $start = Carbon::now()->startOfYear();
                    $end = Carbon::now()->endOfYear();
                    break;
            }
        }

        // Sales Report
        $salesData = Transaction::whereBetween('transaction_date', [$start, $end])
            ->selectRaw('DATE(transaction_date) as date, SUM(total_price) as total, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $totalSales = $salesData->sum('total');
        $totalTransactions = $salesData->sum('count');

        // Expense Report
        $expenseData = Expense::whereBetween('expense_date', [$start, $end])
            ->selectRaw('DATE(expense_date) as date, SUM(total_price) as total, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $totalExpenses = $expenseData->sum('total');

        $storeId = StoreContext::id();

        // Profit calculation (HPP).
        // Produk memakai LEFT JOIN + COALESCE supaya transaksi lama tetap terhitung
        // walau produknya sudah dihapus (soft delete) atau cost_price-nya kosong.
        $costOfGoods = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('products', 'transaction_details.product_id', '=', 'products.id')
            ->when($storeId !== null, fn ($q) => $q->where('transactions.store_id', $storeId))
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->sum(DB::raw('COALESCE(transaction_details.qty, 0) * COALESCE(products.cost_price, 0)'));

        $grossProfit = $totalSales - $costOfGoods;
        $netProfit = $grossProfit - $totalExpenses;

        // Best selling products
        $bestProducts = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->when($storeId !== null, fn ($q) => $q->where('transaction_details.store_id', $storeId))
            ->where(function ($q) {
                $q->whereNull('transactions.transaction_status')
                    ->orWhereNotIn('transactions.transaction_status', ['canceled', 'cancelled', 'failed', 'expired']);
            })
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->select(
                'products.id',
                'products.name',
                'products.price',
                'products.image',
                'categories.name as category',
                'units.symbol as unit_symbol',
                DB::raw('SUM(transaction_details.qty) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.price', 'products.image', 'categories.name', 'units.symbol')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        // Sales by payment method
        $salesByPayment = Transaction::with('paymentMethod')
            ->whereBetween('transaction_date', [$start, $end])
            // Transaksi tunai kini berstatus completed, piutang tetap pending
            // sampai dilunasi: keduanya tetap dihitung sebagai penjualan.
            ->whereNotIn('transaction_status', ['canceled', 'cancelled', 'failed', 'expired'])
            ->select('payment_method_id', DB::raw('SUM(total_price) as total'))
            ->groupBy('payment_method_id')
            ->get();

            // Sales by Payment
            $paymentLabels = $salesByPayment->map(function ($item) {
                return $item->paymentMethod->method_name ?? 'lainnya';
            })->toArray();

            $paymentTotals = $salesByPayment->pluck('total')->toArray();

        // Expense breakdown (dikelompokkan per judul pengeluaran).
        // Jumlah barang & catatan digabung dari data pengeluaran yang ada,
        // tanpa memakai fungsi SQL khusus agar tetap jalan di MySQL & SQLite.
        $expenseBreakdown = Expense::whereBetween('expense_date', [$start, $end])
            ->orderByDesc('expense_date')
            ->get()
            ->groupBy(fn ($expense) => $expense->title ?: 'Lainnya')
            ->map(function ($items, $title) {
                return (object) [
                    'title' => $title,
                    'amounts' => $items->pluck('amount')->filter()->unique()->implode(', '),
                    'notes' => $items->pluck('note')->filter()->unique()->implode(', '),
                    'total' => $items->sum(fn ($expense) => (float) $expense->total_price),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();

        $chartLabels = $salesData->map(fn($item) => Carbon::parse($item->date)->format('d M'))->toArray();
        $chartTotals = $salesData->pluck('total')->toArray();

        return view('pages.reports', compact(
            'period',
            'start',
            'end',
            'salesData',
            'totalSales',
            'totalTransactions',
            'expenseData',
            'totalExpenses',
            'grossProfit',
            'netProfit',
            'costOfGoods',
            'bestProducts',
            'salesByPayment',
            'paymentLabels',
            'paymentTotals',
            'expenseBreakdown',
            'chartLabels',
            'chartTotals'
        ));
    }

    /**
     * Get report data for export
     */
    private function getReportData(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
        } else {
            switch ($period) {
                case 'today':
                    $start = Carbon::today();
                    $end = Carbon::today()->endOfDay();
                    break;
                case 'week':
                    $start = Carbon::now()->startOfWeek();
                    $end = Carbon::now()->endOfWeek();
                    break;
                case 'month':
                default:
                    $start = Carbon::now()->startOfMonth();
                    $end = Carbon::now()->endOfMonth();
                    break;
                case 'year':
                    $start = Carbon::now()->startOfYear();
                    $end = Carbon::now()->endOfYear();
                    break;
            }
        }

        $salesData = Transaction::whereBetween('transaction_date', [$start, $end])
            ->selectRaw('DATE(transaction_date) as date, SUM(total_price) as total, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $totalSales = $salesData->sum('total');
        $totalTransactions = $salesData->sum('count');

        $expenseData = Expense::whereBetween('expense_date', [$start, $end])
            ->selectRaw('DATE(expense_date) as date, SUM(total_price) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $totalExpenses = $expenseData->sum('total');

        $storeId = StoreContext::id();

        $costOfGoods = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('products', 'transaction_details.product_id', '=', 'products.id')
            ->when($storeId !== null, fn ($q) => $q->where('transactions.store_id', $storeId))
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->sum(DB::raw('COALESCE(transaction_details.qty, 0) * COALESCE(products.cost_price, 0)'));

        $grossProfit = $totalSales - $costOfGoods;
        $netProfit = $grossProfit - $totalExpenses;

        $bestProducts = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->when($storeId !== null, fn ($q) => $q->where('transaction_details.store_id', $storeId))
            ->where(function ($q) {
                $q->whereNull('transactions.transaction_status')
                    ->orWhereNotIn('transactions.transaction_status', ['canceled', 'cancelled', 'failed', 'expired']);
            })
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->select(
                'products.name',
                'categories.name as category',
                DB::raw('SUM(transaction_details.qty) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'totalSales' => $totalSales,
            'totalTransactions' => $totalTransactions,
            'totalExpenses' => $totalExpenses,
            'costOfGoods' => $costOfGoods,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'salesData' => $salesData,
            'expenseData' => $expenseData,
            'bestProducts' => $bestProducts,
        ];
    }

    /**
     * Fetch JSON data for real-time chart updates
     */
    public function getChartData(Request $request)
    {
        $period = $request->get('period', 'month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
        } else {
            switch ($period) {
                case 'today':
                    $start = Carbon::today();
                    $end = Carbon::today()->endOfDay();
                    break;
                case 'week':
                    $start = Carbon::now()->startOfWeek();
                    $end = Carbon::now()->endOfWeek();
                    break;
                case 'month':
                default:
                    $start = Carbon::now()->startOfMonth();
                    $end = Carbon::now()->endOfMonth();
                    break;
                case 'year':
                    $start = Carbon::now()->startOfYear();
                    $end = Carbon::now()->endOfYear();
                    break;
            }
        }

        $salesData = Transaction::whereBetween('transaction_date', [$start, $end])
            ->selectRaw('DATE(transaction_date) as date, SUM(total_price) as total, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'labels' => $salesData->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M Y')),
            'totals' => $salesData->pluck('total'),
            'counts' => $salesData->pluck('count'),
            'grand_total' => $salesData->sum('total'),
            'total_transactions' => $salesData->sum('count'),
        ]);
    }

    /**
     * Export report to PDF
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getReportData($request);
        
        $html = view('exports.report-pdf', $data)->render();
        
        return response($html)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'attachment; filename="laporan-keuangan-' . now()->format('Y-m-d') . '.html"');
    }

    /**
     * Export report to Excel (CSV format)
     */
    public function exportExcel(Request $request)
    {
        $data = $this->getReportData($request);
        
        $filename = 'laporan-keuangan-' . now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];
        
        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            
            // UTF-8 BOM for Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Report Header
            fputcsv($file, ['LAPORAN KEUANGAN WARUNGGO']);
            fputcsv($file, ['Periode: ' . $data['start']->format('d M Y') . ' - ' . $data['end']->format('d M Y')]);
            fputcsv($file, ['Digenerate: ' . now()->format('d M Y H:i')]);
            fputcsv($file, []);
            
            // Summary
            fputcsv($file, ['RINGKASAN']);
            fputcsv($file, ['Metrik', 'Nilai']);
            fputcsv($file, ['Total Penjualan', 'Rp ' . number_format($data['totalSales'], 0, ',', '.')]);
            fputcsv($file, ['Total Transaksi', $data['totalTransactions']]);
            fputcsv($file, ['HPP', 'Rp ' . number_format($data['costOfGoods'], 0, ',', '.')]);
            fputcsv($file, ['Laba Kotor', 'Rp ' . number_format($data['grossProfit'], 0, ',', '.')]);
            fputcsv($file, ['Total Pengeluaran', 'Rp ' . number_format($data['totalExpenses'], 0, ',', '.')]);
            fputcsv($file, ['Laba Bersih', 'Rp ' . number_format($data['netProfit'], 0, ',', '.')]);
            fputcsv($file, []);
            
            // Sales by Date
            fputcsv($file, ['PENJUALAN PER HARI']);
            fputcsv($file, ['Tanggal', 'Total Penjualan', 'Jumlah Transaksi']);
            foreach ($data['salesData'] as $sale) {
                fputcsv($file, [
                    Carbon::parse($sale->date)->format('d M Y'),
                    'Rp ' . number_format($sale->total, 0, ',', '.'),
                    $sale->count
                ]);
            }
            fputcsv($file, []);
            
            // Expenses by Date
            fputcsv($file, ['PENGELUARAN PER HARI']);
            fputcsv($file, ['Tanggal', 'Total Pengeluaran']);
            foreach ($data['expenseData'] as $expense) {
                fputcsv($file, [
                    Carbon::parse($expense->date)->format('d M Y'),
                    'Rp ' . number_format($expense->total, 0, ',', '.')
                ]);
            }
            fputcsv($file, []);
            
            // Best Products
            fputcsv($file, ['PRODUK TERLARIS']);
            fputcsv($file, ['Produk', 'Kategori', 'Terjual', 'Pendapatan']);
            foreach ($data['bestProducts'] as $product) {
                fputcsv($file, [
                    $product->name,
                    $product->category,
                    $product->total_sold,
                    'Rp ' . number_format($product->total_revenue, 0, ',', '.')
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }
}
