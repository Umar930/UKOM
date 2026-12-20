<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test panel web setelah data di-scope per warung (store_id).
 */
class WebPanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_bisa_membuka_semua_halaman_utama(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Uji']);

        $category = Category::create(['name' => 'Umum']);
        Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produk Uji',
            'price' => 5000,
            'cost_price' => 4000,
            'stock' => 10,
            'min_stock' => 1,
        ]);
        Expense::create(['store_id' => $store->id, 'title' => 'Gas', 'amount' => '1 tabung', 'total_price' => 20000, 'expense_date' => now()]);
        Transaction::create([
            'store_id' => $store->id,
            'invoice_code' => 'INV-TEST-0001',
            'user_id' => $owner->id,
            'total_price' => 5000,
            'paid_amount' => 5000,
            'change_amount' => 0,
            'transaction_date' => now(),
        ]);

        foreach (['dashboard', 'products', 'transactions', 'expenses', 'reports', 'profile', 'notifications.index'] as $routeName) {
            $this->actingAs($owner)->get(route($routeName))->assertSuccessful();
        }
    }

    public function test_halaman_notifikasi_merender_semua_tipe(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Notifikasi']);
        $this->actingAs($owner);

        $notifications = [
            ['product_alert', 'Stok Produk Habis', ['status' => 'Habis', 'product_name' => 'Kopi', 'product_id' => 1, 'stock' => 0]],
            ['transaction', 'Pembayaran Berhasil', ['status' => 'berhasil', 'invoice_code' => 'INV-1', 'user_name' => 'Kasir', 'user_email' => 'k@example.com', 'payment_method' => 'Cash', 'total_price' => 15000]],
            ['new_order', 'Pesanan Baru Masuk', ['status' => 'lunas', 'invoice_code' => 'INV-2', 'user_name' => 'Kasir', 'user_email' => 'k@example.com', 'total_price' => 20000]],
            ['user_alert', 'User Baru Ditambahkan', ['action' => 'added', 'user_name' => 'Kasir Baru', 'user_email' => 'baru@example.com', 'user_id' => 2]],
        ];

        foreach ($notifications as [$type, $title, $data]) {
            Notification::create([
                'store_id' => $store->id,
                'user_id' => $owner->id,
                'type' => $type,
                'title' => $title,
                'message' => 'Pesan uji',
                'data' => $data,
            ]);
        }

        $response = $this->actingAs($owner)->get(route('notifications.index', ['type' => 'product_alert']));

        $response->assertSuccessful();
        $response->assertSee('Stok Produk Habis');
        $response->assertSee('Sisa Stok');
    }

    public function test_kasir_hanya_melihat_data_warungnya_di_panel_web(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'email' => 'a@example.com']);
        $storeA = Store::create(['user_id' => $ownerA->id, 'store_name' => 'Warung A']);

        $ownerB = User::factory()->create(['role' => 'owner', 'email' => 'b@example.com']);
        $storeB = Store::create(['user_id' => $ownerB->id, 'store_name' => 'Warung B']);

        Expense::create(['store_id' => $storeA->id, 'title' => 'Gas A', 'amount' => '1 tabung', 'total_price' => 1000, 'expense_date' => now()]);
        Expense::create(['store_id' => $storeB->id, 'title' => 'Gas B', 'amount' => '2 tabung', 'total_price' => 2000, 'expense_date' => now()]);

        $response = $this->actingAs($ownerA)->get(route('expenses'));

        $response->assertSuccessful();
        $response->assertSee('Gas A');
        $response->assertDontSee('Gas B');
    }

    public function test_admin_bisa_membuka_manajemen_user_dan_pengaturan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('users'))->assertSuccessful();
        $this->actingAs($admin)->get(route('settings'))->assertSuccessful();
    }
}
