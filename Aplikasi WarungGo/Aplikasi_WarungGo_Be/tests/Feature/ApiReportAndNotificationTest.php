<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Units;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Regresi untuk dua perbaikan di aplikasi Android:
 * 1. Laporan produk terlaris mengirim total_revenue (omzet) + satuan produk.
 * 2. Endpoint notifikasi mendukung filter tipe/tanggal/waktu & pagination.
 */
class ApiReportAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwnerWithStore(): array
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create([
            'user_id' => $owner->id,
            'store_name' => 'Warung Uji',
            'address' => 'Jl. Uji 1',
            'phone' => '08123456789',
        ]);

        $owner->update(['store_id' => $store->id]);

        return [$owner, $store];
    }

    private function makeTransaction(User $owner, Store $store, Product $product, float $qty, ?string $date = null): Transaction
    {
        $transaction = Transaction::create([
            'invoice_code' => 'INV-' . uniqid(),
            'user_id' => $owner->id,
            'store_id' => $store->id,
            'total_price' => $product->price * $qty,
            'payment_status' => 'paid',
            'transaction_status' => 'completed',
            'transaction_date' => $date ?: now(),
        ]);

        TransactionDetail::create([
            'store_id' => $store->id,
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'qty' => $qty,
            'price' => $product->price,
            'subtotal' => $product->price * $qty,
        ]);

        return $transaction;
    }

    public function test_produk_terlaris_mengirim_total_omzet_dan_satuan(): void
    {
        [$owner, $store] = $this->makeOwnerWithStore();
        Sanctum::actingAs($owner);

        $unit = Units::create(['name' => 'Kilogram', 'symbol' => 'kg', 'is_decimal' => true]);
        $category = Category::create(['name' => 'Sembako']);

        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Beras Premium',
            'price' => 14000,
            'stock' => 50,
        ]);

        $this->makeTransaction($owner, $store, $product, 2.5);
        $this->makeTransaction($owner, $store, $product, 1.5);

        $response = $this->getJson('/api/reports/index?period=monthly');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertNotEmpty($data);

        $row = collect($data)->firstWhere('name', 'Beras Premium');

        $this->assertNotNull($row);
        $this->assertEquals(4.0, (float) $row['total_sold']);
        // 2,5 kg + 1,5 kg = 4 kg x Rp 14.000 = Rp 56.000
        $this->assertEquals(56000.0, (float) $row['total_revenue']);
        $this->assertEquals('Kilogram', $row['unit']);
        $this->assertEquals('kg', $row['unit_symbol']);
    }

    public function test_notifikasi_dipaginasi_10_per_halaman_dan_terbaru_di_atas(): void
    {
        [$owner, $store] = $this->makeOwnerWithStore();
        Sanctum::actingAs($owner);

        foreach (range(1, 12) as $i) {
            $notification = Notification::create([
                'store_id' => $store->id,
                'user_id' => $owner->id,
                'type' => 'transaction',
                'title' => "Notif {$i}",
                'message' => 'Pesan',
            ]);

            // created_at tidak fillable, jadi di-set manual agar urutannya pasti.
            $notification->forceFill(['created_at' => now()->subMinutes($i)])->save();
        }

        $response = $this->getJson('/api/notifications?per_page=10&page=1');

        $response->assertOk()
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.last_page', 2)
            ->assertJsonCount(10, 'data.data');

        // Notifikasi paling baru (1 menit lalu) harus berada di urutan pertama.
        $this->assertEquals('Notif 1', $response->json('data.data.0.title'));

        $second = $this->getJson('/api/notifications?per_page=10&page=2');
        $second->assertOk()->assertJsonCount(2, 'data.data');
    }

    public function test_notifikasi_bisa_difilter_tipe_dan_rentang_tanggal(): void
    {
        [$owner, $store] = $this->makeOwnerWithStore();
        Sanctum::actingAs($owner);

        $old = Notification::create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'type' => 'product_alert',
            'title' => 'Stok Menipis',
            'message' => 'Sisa 2',
        ]);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();

        Notification::create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'type' => 'new_order',
            'title' => 'Pesanan Baru',
            'message' => 'Pesanan masuk',
        ]);

        $onlyProduct = $this->getJson('/api/notifications?type=product_alert');
        $onlyProduct->assertOk()->assertJsonCount(1, 'data.data');
        $this->assertEquals('product_alert', $onlyProduct->json('data.data.0.type'));

        $range = $this->getJson('/api/notifications?date_from=' . now()->subDay()->toDateString());
        $range->assertOk()->assertJsonCount(1, 'data.data');
        $this->assertEquals('new_order', $range->json('data.data.0.type'));
    }
}
