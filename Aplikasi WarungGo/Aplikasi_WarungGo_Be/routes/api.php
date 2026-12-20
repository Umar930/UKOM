<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\ExpenseController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\PaymentMethodController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\StoreController;
use App\Http\Controllers\API\TransactionController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| WarungGo API Routes
| Base URL: /api
|
*/

// =============================================
// PUBLIC ROUTES (No Authentication Required)
// =============================================
Route::prefix('auth')->group(function () {
    // POST /api/auth/register - Register new owner
    Route::post('/register', [AuthController::class, 'register']);

    // POST - Otp on email
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

    // POST /api/auth/login - Login user
    Route::post('/login', [AuthController::class, 'login']);

    // - Login Google
    Route::post('/google', [AuthController::class, 'googleLoginApi']);

    Route::post('/forgot-password/send-otp', [AuthController::class, 'sendForgotPasswordOtp']);
    Route::post('/forgot-password/verify-otp', [AuthController::class, 'verifyForgotPasswordOtp']);
    Route::post('/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp']);
});

// =============================================
// PAYMENT WEBHOOK (Midtrans Server-to-Server)
// =============================================
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);

// =============================================
// PROTECTED ROUTES (Authentication Required)
// =============================================
Route::middleware(['auth:sanctum', 'store.context'])->group(function () {

    // =============================================
    // AUTH ROUTES
    // =============================================
    Route::prefix('auth')->group(function () {
        // POST /api/auth/logout - Logout user
        Route::post('/logout', [AuthController::class, 'logout']);

        // GET /api/auth/profile - Get current user profile
        Route::get('/profile', [AuthController::class, 'profile']);

        // PUT /api/auth/profile - Update profile
        Route::put('/profile', [AuthController::class, 'updateProfile']);

        // POST /api/auth/profile/photo - Upload profile photo
        Route::post('/profile/photo', [AuthController::class, 'updateProfilePhoto']);

        Route::post('/password', [AuthController::class, 'updatePassword']);
    });

    // =============================================
    // DASHBOARD ROUTES (All Authenticated Users)
    // =============================================
    // GET /api/dashboard/summary - Get dashboard summary
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // =============================================
    // STORE ROUTES (Owner Only)
    // =============================================
    Route::middleware('role:owner')->prefix('store')->group(function () {
        // GET /api/store - Get store detail
        Route::get('/', [StoreController::class, 'show']);

        // POST /api/store - Create store
        Route::post('/', [StoreController::class, 'store']);

        // PUT /api/store - Update store
        Route::put('/', [StoreController::class, 'update']);
    });
    Route::middleware('role:kasir')->prefix('store')->group(function () {
        // GET /api/store - Get store detail
        Route::get('/', [StoreController::class, 'show']);
    });

    // =============================================
    // USER MANAGEMENT ROUTES (Owner Only)
    // =============================================
    Route::middleware('role:owner')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // =============================================
    // CATEGORY ROUTES
    // =============================================
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    Route::middleware('role:owner,kasir')->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });

    // =============================================
    // PRODUCT ROUTES
    // =============================================
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
    Route::get('/products/best-sellers', [ProductController::class, 'bestSellers']);
    Route::get('/products/barcode', [ProductController::class, 'findByBarcode']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::get('/units', function () {
        return response()->json([
            'success' => true,
            'data' => \App\Models\Units::orderBy('id')->get(['id', 'name', 'symbol', 'is_decimal']),
        ]);
    });

    Route::middleware('role:owner,kasir')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::post('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });

    // =============================================
    // PAYMENT METHOD ROUTES
    // =============================================
    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
    Route::get('/payment-methods/{payment_method}', [PaymentMethodController::class, 'show']);

    Route::middleware('role:owner,kasir')->group(function () {
        Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
        Route::put('/payment-methods/{payment_method}', [PaymentMethodController::class, 'update']);
        Route::delete('/payment-methods/{payment_method}', [PaymentMethodController::class, 'destroy']);
    });

    // =============================================
    // TRANSACTION ROUTES (POS)
    // =============================================
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/today', [TransactionController::class, 'today']);
    Route::get('/transactions/my', [TransactionController::class, 'myTransactions']);
    Route::get('/transactions/invoice/{invoice}', [TransactionController::class, 'showByInvoice']);
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);
    Route::post('/transactions', [TransactionController::class, 'store']);

    // PATCH /api/transactions/{transaction}/settle - Lunasi piutang / kasbon
    Route::patch('/transactions/{transaction}/settle', [TransactionController::class, 'settle']);

    // =============================================
    // EXPENSE ROUTES (Owner & Admin Only)
    // =============================================
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::get('/expenses/today', [ExpenseController::class, 'today']);
        Route::get('/expenses/{expense}', [ExpenseController::class, 'show']);
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update']);
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
    });

    // =============================================
    // REPORT ROUTES (Owner & Admin Only)
    // =============================================
    Route::middleware('role:owner')->prefix('reports')->group(function () {
        Route::get('/index', [ReportController::class, 'index']);
        Route::get('/sales', [ReportController::class, 'sales']);
        Route::get('/expenses', [ReportController::class, 'expenses']);
        Route::get('/profit', [ReportController::class, 'profit']);
    });

    // =============================================
    // PAYMENT ROUTES (Snap API)
    // =============================================
    Route::prefix('payments')->group(function () {
        Route::post('/create', [PaymentController::class, 'createPayment']);
        Route::get('/status/{invoice}', [PaymentController::class, 'getPaymentStatus']);
    });

    // =============================================
    // NOTIFICATION ROUTES
    // =============================================
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::put('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::put('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });
});
