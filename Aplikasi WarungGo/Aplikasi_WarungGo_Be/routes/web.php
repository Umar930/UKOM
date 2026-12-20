<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\TransactionController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\StoreController;
use App\Http\Controllers\Web\UnitController;
use App\Http\Controllers\Web\PaymentMethodController;
use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\TwoFactorController;

/*
|--------------------------------------------------------------------------
| Web Routes - WarungGo
|--------------------------------------------------------------------------
|
| Panel web dipisah menjadi dua dunia:
|
| 1. OWNER (pemilik warung)  : dashboard operasional, produk & stok,
|                              transaksi, laporan keuangan, pengeluaran,
|                              serta profil, notifikasi, dan settings.
| 2. ADMIN (pusat/platform)  : dashboard platform, manajemen user, warung,
|                              kategori, satuan, dan metode pembayaran,
|                              serta profil, notifikasi, dan settings.
|
| Kasir tidak memiliki akses ke panel web (hanya aplikasi Android).
|
*/

// Redirect root to login or dashboard
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Guest Routes (not logged in)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    // Register web: owner (data diri + informasi warung) / admin (data diri saja)
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::get('auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

    // Challenge 2FA setelah password + captcha lolos
    Route::get('/two-factor-challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])
        ->middleware('throttle:6,1')
        ->name('two-factor.verify');

    // Lupa Password (3 langkah): email + captcha -> OTP -> password baru
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendForgotPasswordOtp'])->name('password.email');
    Route::get('/forgot-password/verify', [AuthController::class, 'showVerifyOtpForm'])->name('password.verify');
    Route::post('/forgot-password/verify', [AuthController::class, 'verifyForgotPasswordOtp'])->name('password.verify.submit');
    Route::get('/forgot-password/reset', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/forgot-password/reset', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Backup data: autentikasi saja agar kasir bisa ditolak eksplisit dengan 403
// di controller (admin = global, owner = hanya warungnya sendiri).
Route::middleware(['auth', 'store.context'])->group(function () {
    Route::get('/settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');
});

/*
|--------------------------------------------------------------------------
| Halaman bersama owner & admin
|--------------------------------------------------------------------------
| Dashboard, profil, notifikasi, settings, keamanan sesi, dan API bantu
| untuk form (pencarian produk, kategori, metode pembayaran).
| Isi dashboard & settings dibedakan berdasarkan role di controller.
*/
Route::middleware(['auth', 'store.context', 'role:admin,owner'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard: owner -> operasional warung, admin -> ringkasan platform
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->middleware('role:admin')->name('admin.dashboard');

    // Two-Factor Authentication + keamanan sesi
    Route::post('/settings/2fa/enable', [TwoFactorController::class, 'enable'])->name('settings.2fa.enable');
    Route::post('/settings/2fa/confirm', [TwoFactorController::class, 'confirm'])->name('settings.2fa.confirm');
    Route::delete('/settings/2fa/disable', [TwoFactorController::class, 'disable'])->name('settings.2fa.disable');
    Route::post('/settings/logout-other-devices', [TwoFactorController::class, 'logoutOtherDevices'])->name('settings.logout-other-devices');

    // Settings (owner: informasi warung | admin: ringkasan platform)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/store', [ProfileController::class, 'updateStore'])->name('profile.store');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto'])->name('profile.photo.delete');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');

    // APIs pendukung form
    Route::prefix('api-web')->group(function () {
        Route::get('/products/search', function (\Illuminate\Http\Request $request) {
            return \App\Models\Product::where('name', 'like', '%' . $request->q . '%')
                ->orWhere('barcode', 'like', '%' . $request->q . '%')
                ->limit(10)
                ->get(['id', 'name', 'barcode', 'price', 'stock']);
        });

        Route::get('/products/barcode/{barcode}', function ($barcode) {
            $product = \App\Models\Product::where('barcode', $barcode)->first();
            return $product ? response()->json($product) : response()->json(['error' => 'Not found'], 404);
        });

        Route::get('/categories', function () {
            return \App\Models\Category::orderBy('name')->get();
        });

        Route::get('/units', function () {
            return \App\Models\Units::orderBy('name')->get();
        });

        Route::get('/payment-methods', function () {
            return \App\Models\PaymentMethod::orderBy('method_name')->get();
        });
    });
});

/*
|--------------------------------------------------------------------------
| OWNER ONLY - operasional warung
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'store.context', 'role:owner'])->group(function () {
    // Products
    Route::get('/products', [ProductController::class, 'index'])->name('products');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('/products/{product}/stock', [ProductController::class, 'updateStock'])->name('products.stock');

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/chart-data', [ReportController::class, 'getChartData'])->name('reports.chart-data');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

    // Informasi warung milik owner (bagian dari halaman Settings)
    Route::put('/settings/store', [SettingsController::class, 'updateStore'])->name('settings.store');
});

/*
|--------------------------------------------------------------------------
| ADMIN ONLY - manajemen platform
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'store.context', 'role:admin'])->group(function () {
    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::post('/users', [UserController::class, 'store'])->name('web.users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('web.users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('web.users.destroy');

    // Store Management
    Route::get('/stores', [StoreController::class, 'index'])->name('stores');
    Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
    Route::patch('/stores/{store}/toggle', [StoreController::class, 'toggle'])->name('stores.toggle');
    Route::delete('/stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');

    // Category Management
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Unit Management
    Route::get('/units', [UnitController::class, 'index'])->name('units');
    Route::post('/units', [UnitController::class, 'store'])->name('units.store');
    Route::put('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
    Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

    // Payment Method Management
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');
});
