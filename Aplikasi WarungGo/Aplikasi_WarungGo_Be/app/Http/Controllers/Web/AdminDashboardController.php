<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\Units;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard khusus admin pusat: ringkasan platform, bukan operasional warung.
 */
class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $range = (int) $request->query('range', 7);
        if (! in_array($range, [7, 30], true)) {
            $range = 7;
        }

        // ---------------------------------------------------------------
        // KPI utama platform
        // ---------------------------------------------------------------
        $roleCounts = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $stats = [
            'total_users' => (int) $roleCounts->sum(),
            'total_stores' => Store::count(),
            'total_categories' => Category::count(),
            'total_units' => Units::count(),
            'total_payment_methods' => PaymentMethod::count(),
        ];

        // Rincian user per role untuk ditampilkan di bawah KPI "Total User".
        $userBreakdown = [
            'owner' => (int) ($roleCounts['owner'] ?? 0),
            'kasir' => (int) ($roleCounts['kasir'] ?? 0),
            'admin' => (int) ($roleCounts['admin'] ?? 0),
        ];

        $platform = [
            'stores_active' => Store::where('is_active', true)->count(),
            'stores_inactive' => Store::where('is_active', false)->count(),
        ];

        // ---------------------------------------------------------------
        // Grafik pertumbuhan platform (pendaftaran warung & user per hari)
        // ---------------------------------------------------------------
        $startDate = Carbon::today()->subDays($range - 1)->startOfDay();
        $endDate = Carbon::today()->endOfDay();

        $rawUsers = User::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'date')
            ->toArray();

        $rawStores = Store::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'date')
            ->toArray();

        $growth = [];
        for ($i = $range - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->format('Y-m-d');

            $growth[] = [
                'date' => $date->format('d M'),
                'label' => $date->isoFormat('D MMM'),
                'users' => (int) ($rawUsers[$key] ?? 0),
                'stores' => (int) ($rawStores[$key] ?? 0),
            ];
        }

        $growthTotals = [
            'users' => array_sum(array_column($growth, 'users')),
            'stores' => array_sum(array_column($growth, 'stores')),
        ];

        // ---------------------------------------------------------------
        // Warung & user terbaru
        // ---------------------------------------------------------------
        $latestStores = Store::with('user')
            ->withCount(['products', 'transactions'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $latestUsers = User::orderByDesc('created_at')
            ->limit(5)
            ->get();

        // ---------------------------------------------------------------
        // Aktivitas terakhir (audit trail mini)
        // ---------------------------------------------------------------
        $activities = ActivityLog::orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return view('pages.admin.dashboard', compact(
            'stats',
            'userBreakdown',
            'platform',
            'range',
            'growth',
            'growthTotals',
            'latestStores',
            'latestUsers',
            'activities'
        ));
    }
}
