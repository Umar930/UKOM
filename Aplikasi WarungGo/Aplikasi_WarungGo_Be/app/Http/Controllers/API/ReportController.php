<?php

namespace App\Http\Controllers\API;

use App\Services\ReportService;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends BaseController
{

    public function index(Request $request): JsonResponse
    {

        $request->validate([
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly,custom'],
            'start_date' => ['required_if:period,custom', 'date'],
            'end_date' => ['required_if:period,custom', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($period === 'daily') {
            $start = Carbon::now()->startOfDay();
            $end = Carbon::now()->endOfDay();
        } elseif ($period === 'weekly') {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();
        } elseif ($period === 'custom' && $startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
        } else { 
            $start = Carbon::now()->startOfMonth();
            $end = Carbon::now()->endOfMonth();
        }

        $storeId = StoreContext::id();

        $bestProducts = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->when($storeId !== null, fn ($q) => $q->where('transaction_details.store_id', $storeId))
            // Ikuti aturan yang sama dengan laporan lain: semua transaksi dihitung
            // kecuali yang dibatalkan/gagal/kedaluwarsa.
            ->whereNotIn('transactions.transaction_status', ['canceled', 'cancelled', 'failed', 'expired'])
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->select(
                'products.id', 
                'products.name', 
                'products.price', 
                'products.image',
                'units.name as unit_name',
                'units.symbol as unit_symbol',
                DB::raw('SUM(transaction_details.qty) as total_sold'),
                // Total nilai penjualan produk tersebut (qty x harga saat transaksi).
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.price', 'products.image', 'units.name', 'units.symbol')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'total_sold' => (int) $product->total_sold,
                    'total_revenue' => (float) $product->total_revenue,
                    'image_url' => $product->image ? asset('storage/' . $product->image) : null,
                    'category' => '',
                    'unit' => $product->unit_name ?: '',
                    'unit_symbol' => $product->unit_symbol ?: '',
                ];
            });

        return $this->successResponse($bestProducts);

    }

    public function __construct(
        private ReportService $reportService
    ) {}

    /**
     * Get sales report
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function sales(Request $request): JsonResponse
    {
        $request->validate([
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly,custom'],
            'start_date' => ['required_if:period,custom', 'date'],
            'end_date' => ['required_if:period,custom', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $request->input('period', 'daily');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $report = $this->reportService->getSalesReport($period, $startDate, $endDate);

        return $this->successResponse($report);
    }

    /**
     * Get expense report
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function expenses(Request $request): JsonResponse
    {
        $request->validate([
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly,custom'],
            'start_date' => ['required_if:period,custom', 'date'],
            'end_date' => ['required_if:period,custom', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $request->input('period', 'daily');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $report = $this->reportService->getExpenseReport($period, $startDate, $endDate);

        return $this->successResponse($report);
    }

    /**
     * Get profit report
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function profit(Request $request): JsonResponse
    {
        $request->validate([
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly,custom'],
            'start_date' => ['required_if:period,custom', 'date'],
            'end_date' => ['required_if:period,custom', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $request->input('period', 'daily');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $report = $this->reportService->getProfitReport($period, $startDate, $endDate);

        return $this->successResponse($report);
    }
}
