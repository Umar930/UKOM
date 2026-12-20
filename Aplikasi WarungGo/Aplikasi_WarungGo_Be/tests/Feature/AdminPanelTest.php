<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\Units;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemisahan panel owner & admin beserta halaman manajemen platform.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function owner(): User
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Owner']);

        return $owner;
    }

    // =====================================================================
    // DASHBOARD ADMIN
    // =====================================================================

    public function test_dashboard_admin_menampilkan_kpi_dan_rincian_role(): void
    {
        $admin = $this->admin();

        User::factory()->count(2)->create(['role' => 'owner']);
        User::factory()->count(3)->create(['role' => 'kasir']);
        User::factory()->count(1)->create(['role' => 'admin']);

        Store::create(['user_id' => $admin->id, 'store_name' => 'Warung Satu']);
        Store::create(['user_id' => $admin->id, 'store_name' => 'Warung Dua']);
        Category::create(['name' => 'Minuman']);
        Category::create(['name' => 'Makanan']);
        Units::create(['name' => 'Kilogram', 'symbol' => 'kg', 'is_decimal' => true]);
        PaymentMethod::create(['method_name' => 'Tunai Uji']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertSuccessful();
        $response->assertSee('Dashboard Admin');
        $response->assertSee('Total User');
        $response->assertSee('Total Warung');
        $response->assertSee('Total Kategori');
        $response->assertSee('Total Satuan');
        $response->assertSee('Metode Pembayaran');
        // Rincian role di bawah KPI Total User: 2 owner, 3 kasir, 2 admin
        // (angka dan label berada di dua baris terpisah dalam satu kartu).
        $response->assertSeeInOrder(['Total User', '2', 'Owner', '3', 'Kasir', '2', 'Admin']);
        // Tabel & aktivitas.
        $response->assertSee('Warung Terbaru');
        $response->assertSee('User Terbaru');
        $response->assertSee('Aktivitas Terakhir');
        $response->assertSee('Lihat Semua');
    }

    public function test_dashboard_admin_menampilkan_grafik_pertumbuhan(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('dashboard', ['range' => 30]));

        $response->assertSuccessful();
        $response->assertSee('Grafik Pertumbuhan Platform');
        $response->assertSee('growthChart', false);
        $response->assertSee('30 hari terakhir');
    }

    public function test_dashboard_owner_tetap_operasional_warung(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertSuccessful();
        $response->assertDontSee('Dashboard Admin');
        $response->assertDontSee('Grafik Pertumbuhan Platform');
    }

    // =====================================================================
    // PEMISAHAN AKSES
    // =====================================================================

    public function test_owner_tidak_bisa_membuka_halaman_manajemen_platform(): void
    {
        $owner = $this->owner();

        foreach (['users', 'stores', 'categories', 'units', 'payment-methods'] as $routeName) {
            $this->actingAs($owner)
                ->get(route($routeName))
                ->assertRedirect(route('dashboard'));
        }
    }

    public function test_admin_tidak_bisa_membuka_halaman_operasional_warung(): void
    {
        $admin = $this->admin();

        foreach (['products', 'transactions', 'expenses', 'reports'] as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertRedirect(route('dashboard'));
        }
    }

    public function test_owner_tetap_bisa_membuka_settings_dan_profil(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('settings'))->assertSuccessful();
        $this->actingAs($owner)->get(route('profile'))->assertSuccessful();
        $this->actingAs($owner)->get(route('notifications.index'))->assertSuccessful();
    }

    public function test_sidebar_owner_dan_admin_berbeda(): void
    {
        $owner = $this->owner();
        $ownerMenu = $this->actingAs($owner)->get(route('dashboard'))->getContent();

        $this->assertStringContainsString('Panel Owner', $ownerMenu);
        // Menu operasional warung tersedia sebagai tautan.
        $this->assertStringContainsString('href="' . route('products') . '"', $ownerMenu);
        $this->assertStringContainsString('href="' . route('expenses') . '"', $ownerMenu);
        // Menu manajemen platform tidak ada untuk owner.
        $this->assertStringNotContainsString('href="' . route('stores') . '"', $ownerMenu);
        $this->assertStringNotContainsString('href="' . route('units') . '"', $ownerMenu);
        $this->assertStringNotContainsString('href="' . route('users') . '"', $ownerMenu);

        $admin = $this->admin();
        $adminMenu = $this->actingAs($admin)->get(route('dashboard'))->getContent();

        $this->assertStringContainsString('Panel Admin', $adminMenu);
        $this->assertStringContainsString('Manajemen Platform', $adminMenu);
        $this->assertStringContainsString('href="' . route('users') . '"', $adminMenu);
        $this->assertStringContainsString('href="' . route('stores') . '"', $adminMenu);
        $this->assertStringContainsString('href="' . route('units') . '"', $adminMenu);
        $this->assertStringContainsString('href="' . route('payment-methods') . '"', $adminMenu);
        // Menu operasional warung tidak ada untuk admin.
        $this->assertStringNotContainsString('href="' . route('products') . '"', $adminMenu);
        $this->assertStringNotContainsString('href="' . route('transactions') . '"', $adminMenu);
    }

    // =====================================================================
    // STORE MANAGEMENT
    // =====================================================================

    public function test_store_management_menampilkan_semua_warung(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'owner', 'name' => 'Budi Owner']);
        Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Budi', 'is_active' => true]);
        Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Tutup', 'is_active' => false]);

        $response = $this->actingAs($admin)->get(route('stores'));

        $response->assertSuccessful();
        $response->assertSee('Warung Budi');
        $response->assertSee('Warung Tutup');
        $response->assertSee('Budi Owner');
        $response->assertSee('Nonaktifkan');
        $response->assertSee('Aktifkan');
    }

    public function test_admin_bisa_mengubah_data_warung(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Lama']);

        $response = $this->actingAs($admin)->put(route('stores.update', $store), [
            'store_name' => 'Warung Baru',
            'address' => 'Jl. Merdeka 1',
            'phone' => '08123456789',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('stores'));
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'store_name' => 'Warung Baru']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'store.updated']);
    }

    public function test_admin_bisa_menonaktifkan_warung(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Aktif']);

        $this->actingAs($admin)->patch(route('stores.toggle', $store))->assertRedirect(route('stores'));

        $this->assertFalse($store->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'store.deactivated']);
    }

    // =====================================================================
    // CATEGORY / UNIT / PAYMENT METHOD MANAGEMENT
    // =====================================================================

    public function test_admin_bisa_mengelola_kategori(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Snack'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Snack']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'category.created']);

        $category = Category::where('name', 'Snack')->first();

        $this->actingAs($admin)->put(route('categories.update', $category), ['name' => 'Snack Kering'])
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Snack Kering']);

        $this->actingAs($admin)->delete(route('categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['name' => 'Snack Kering']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'category.deleted']);
    }

    public function test_admin_bisa_mengelola_satuan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('units.store'), [
            'name' => 'Liter',
            'symbol' => 'l',
            'is_decimal' => 1,
        ])->assertRedirect(route('units'));

        $this->assertDatabaseHas('units', ['name' => 'Liter', 'is_decimal' => 1]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'unit.created']);

        $unit = Units::where('name', 'Liter')->first();

        $this->actingAs($admin)->put(route('units.update', $unit), [
            'name' => 'Liter',
            'symbol' => 'L',
            'is_decimal' => 1,
        ])->assertRedirect(route('units'));

        $this->assertSame('L', $unit->fresh()->symbol);

        $this->actingAs($admin)->delete(route('units.destroy', $unit))->assertRedirect(route('units'));
        $this->assertDatabaseMissing('units', ['name' => 'Liter']);
    }

    public function test_satuan_yang_dipakai_produk_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(['user_id' => $owner->id, 'store_name' => 'Warung Pakai Satuan']);
        $unit = Units::create(['name' => 'Pcs', 'symbol' => 'pcs', 'is_decimal' => false]);

        \App\Models\Product::create([
            'store_id' => $store->id,
            'unit_id' => $unit->id,
            'name' => 'Produk Satuan',
            'price' => 1000,
            'cost_price' => 800,
            'stock' => 5,
            'min_stock' => 1,
        ]);

        $response = $this->actingAs($admin)->delete(route('units.destroy', $unit));

        $response->assertRedirect(route('units'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }

    public function test_admin_bisa_mengelola_metode_pembayaran(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('payment-methods.store'), [
            'method_name' => 'QRIS Uji',
            'code' => 'qris_uji',
        ])->assertRedirect(route('payment-methods'));

        $this->assertDatabaseHas('payment_methods', ['method_name' => 'QRIS Uji']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment_method.created']);

        $method = PaymentMethod::where('method_name', 'QRIS Uji')->first();

        $this->actingAs($admin)->put(route('payment-methods.update', $method), [
            'method_name' => 'QRIS Bank',
            'code' => 'qris_uji',
        ])->assertRedirect(route('payment-methods'));

        $this->assertDatabaseHas('payment_methods', ['method_name' => 'QRIS Bank']);

        $this->actingAs($admin)->delete(route('payment-methods.destroy', $method))->assertRedirect(route('payment-methods'));
        $this->assertDatabaseMissing('payment_methods', ['method_name' => 'QRIS Bank']);
    }

    // =====================================================================
    // HALAMAN
    // =====================================================================

    public function test_semua_halaman_manajemen_admin_bisa_dibuka(): void
    {
        $admin = $this->admin();

        Category::create(['name' => 'Umum']);
        Units::create(['name' => 'Pcs', 'symbol' => 'pcs', 'is_decimal' => false]);
        PaymentMethod::create(['method_name' => 'Tunai']);

        foreach (['users', 'stores', 'categories', 'units', 'payment-methods', 'settings', 'profile', 'notifications.index'] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertSuccessful();
        }
    }

    public function test_settings_admin_menampilkan_ringkasan_platform(): void
    {
        $admin = $this->admin();
        Category::create(['name' => 'Umum']);

        $response = $this->actingAs($admin)->get(route('settings'));

        $response->assertSuccessful();
        $response->assertSee('Ringkasan Platform');
        $response->assertDontSee('Metode Pembayaran</h3>', false);
    }
}
