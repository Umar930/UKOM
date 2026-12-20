<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\PaymentMethod;
use App\Support\StoreContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * Show settings page
     */
    public function index()
    {
        $user = Auth::user();
        $storeId = StoreContext::id();
        $store = $storeId ? Store::find($storeId) : null;

        // Ringkasan platform khusus admin (metode pembayaran & satuan kini
        // punya halaman manajemen sendiri).
        $platformSummary = null;

        if ($user->role === 'admin') {
            $platformSummary = [
                'users' => \App\Models\User::count(),
                'stores' => Store::count(),
                'categories' => \App\Models\Category::count(),
                'units' => \App\Models\Units::count(),
                'payment_methods' => PaymentMethod::count(),
                'activities' => \App\Models\ActivityLog::orderByDesc('created_at')->orderByDesc('id')->limit(6)->get(),
            ];
        }

        // Aktivitas login diambil dari tabel sessions milik user ini.
        $loginActivities = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'is_current' => $session->id === session()->getId(),
                    'ip' => $session->ip_address ?: '-',
                    'device' => $this->detectDevice($session->user_agent),
                    'last_activity' => Carbon::createFromTimestamp((int) $session->last_activity),
                ];
            })
            ->values();

        return view('pages.settings', compact('store', 'user', 'loginActivities', 'platformSummary'));
    }

    /**
     * Ubah user agent menjadi label perangkat yang mudah dibaca.
     */
    private function detectDevice(?string $userAgent): string
    {
        $ua = strtolower($userAgent ?? '');

        if ($ua === '') {
            return 'Perangkat Tidak Dikenal';
        }

        $browser = match (true) {
            str_contains($ua, 'edg/') || str_contains($ua, 'edge') => 'Microsoft Edge',
            str_contains($ua, 'opr/') || str_contains($ua, 'opera') => 'Opera',
            str_contains($ua, 'chrome') && ! str_contains($ua, 'chromium') => 'Chrome',
            str_contains($ua, 'firefox') => 'Firefox',
            str_contains($ua, 'safari') && ! str_contains($ua, 'chrome') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'iphone') => 'iPhone',
            str_contains($ua, 'ipad') => 'iPad',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'macintosh') || str_contains($ua, 'mac os') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => 'Perangkat Tidak Dikenal',
        };

        return $browser . ' di ' . $os;
    }

    /**
     * Update store settings
     */
    public function updateStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
        ]);

        $storeId = StoreContext::id();

        if ($storeId) {
            Store::whereKey($storeId)->update($validated);
        } else {
            Store::updateOrCreate(['user_id' => $user->id], $validated);
        }

        return redirect()->route('settings')->with('success', 'Pengaturan toko berhasil diupdate!');
    }

    /**
     * Download backup data
     */
    public function backup()
    {
        $user = Auth::user();

        // Hanya admin pusat & owner yang boleh mengunduh backup.
        if (! in_array($user->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses ditolak. Hanya admin atau owner yang dapat mengunduh backup.');
        }

        $isAdmin = $user->role === 'admin';
        $storeId = StoreContext::id();

        if (! $isAdmin && ! $storeId) {
            abort(403, 'Akun owner ini belum memiliki warung sehingga tidak ada data untuk diunduh.');
        }

        $store = $storeId ? Store::find($storeId) : null;

        // Owner: model BelongsToStore otomatis terfilter ke store_id miliknya.
        // Admin pusat: StoreContext null sehingga seluruh data global ikut.
        $data = [
            'scope' => $isAdmin ? 'global' : 'store',
            'exported_at' => now()->toDateTimeString(),
            'exported_by' => $user->name,
            'store' => $store,
            'products' => \App\Models\Product::with('category', 'unit')->get(),
            'categories' => \App\Models\Category::orderBy('name')->get(),
            'transactions' => \App\Models\Transaction::with(['user', 'paymentMethod', 'details.product'])->get(),
            'payments' => \App\Models\Payment::all(),
            'expenses' => \App\Models\Expense::all(),
            'notifications' => \App\Models\Notification::all(),
            'payment_methods' => PaymentMethod::all(),
            'users' => $isAdmin
                ? \App\Models\User::select('id', 'name', 'email', 'role', 'created_at')->get()
                : \App\Models\User::forStore($storeId)->select('id', 'name', 'email', 'role', 'created_at')->get(),
        ];

        $filename = 'warunggo_backup_' . now()->format('Y-m-d_His') . '.json';

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
