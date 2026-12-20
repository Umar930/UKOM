<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Status transaksi POS:
 * - tunai / non-piutang -> paid + completed
 * - piutang / kasbon     -> pending sampai dilunasi
 */
class TransactionStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Store $store;
    private Product $product;
    private PaymentMethod $cash;
    private PaymentMethod $receivable;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->store = Store::create(['user_id' => $this->owner->id, 'store_name' => 'Warung Uji']);

        $category = Category::create(['name' => 'Sembako']);
        $this->product = Product::create([
            'store_id' => $this->store->id,
            'category_id' => $category->id,
            'name' => 'Beras 1kg',
            'price' => 15000,
            'cost_price' => 12000,
            'stock' => 50,
            'min_stock' => 5,
        ]);

        $this->cash = PaymentMethod::create(['method_name' => 'Cash', 'code' => 'cash']);
        $this->receivable = PaymentMethod::create(['method_name' => 'Piutang / Kasbon', 'code' => 'receivable']);

        Sanctum::actingAs($this->owner);
    }

    private function createTransaction(int $paymentMethodId, float $paidAmount): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/transactions', [
            'items' => [['product_id' => $this->product->id, 'qty' => 2]],
            'payment_method_id' => $paymentMethodId,
            'paid_amount' => $paidAmount,
        ]);
    }

    public function test_transaksi_tunai_langsung_lunas_completed(): void
    {
        $this->createTransaction($this->cash->id, 50000)->assertSuccessful();

        $trx = Transaction::withoutGlobalScope('store')->latest('id')->firstOrFail();

        $this->assertSame('paid', $trx->payment_status);
        $this->assertSame('completed', $trx->transaction_status);
        $this->assertSame('Cash', $trx->payment_method);
        $this->assertSame($this->cash->id, (int) $trx->payment_method_id);
        $this->assertNotNull($trx->paid_at);
        $this->assertEquals(50000, (float) $trx->paid_amount);
        $this->assertEquals(20000, (float) $trx->change_amount);
        $this->assertSame($this->store->id, (int) $trx->store_id);
    }

    public function test_transaksi_piutang_tetap_pending_dan_boleh_dibayar_nol(): void
    {
        $this->createTransaction($this->receivable->id, 0)->assertSuccessful();

        $trx = Transaction::withoutGlobalScope('store')->latest('id')->firstOrFail();

        $this->assertSame('pending', $trx->payment_status);
        $this->assertSame('pending', $trx->transaction_status);
        $this->assertSame('Piutang / Kasbon', $trx->payment_method);
        $this->assertNull($trx->paid_at);
        $this->assertEquals(0, (float) $trx->paid_amount);
    }

    public function test_piutang_bisa_dilunasi_dan_status_berubah(): void
    {
        $this->createTransaction($this->receivable->id, 0)->assertSuccessful();
        $trx = Transaction::withoutGlobalScope('store')->latest('id')->firstOrFail();

        $this->patchJson("/api/transactions/{$trx->id}/settle")
            ->assertSuccessful()
            ->assertJsonPath('success', true);

        $trx->refresh();

        $this->assertSame('paid', $trx->payment_status);
        $this->assertSame('completed', $trx->transaction_status);
        $this->assertNotNull($trx->paid_at);
        $this->assertEquals((float) $trx->total_price, (float) $trx->paid_amount);

        // Tidak bisa dilunasi dua kali.
        $this->patchJson("/api/transactions/{$trx->id}/settle")->assertStatus(400);
    }

    public function test_transaksi_tunai_tidak_bisa_dilunasi_manual(): void
    {
        $this->createTransaction($this->cash->id, 50000)->assertSuccessful();
        $trx = Transaction::withoutGlobalScope('store')->latest('id')->firstOrFail();

        $this->patchJson("/api/transactions/{$trx->id}/settle")->assertStatus(400);
    }

    public function test_piutang_warung_lain_tidak_bisa_dilunasi(): void
    {
        $this->createTransaction($this->receivable->id, 0)->assertSuccessful();
        $trx = Transaction::withoutGlobalScope('store')->latest('id')->firstOrFail();

        $otherOwner = User::factory()->create(['role' => 'owner', 'email' => 'lain@example.com']);
        Store::create(['user_id' => $otherOwner->id, 'store_name' => 'Warung Lain']);

        Sanctum::actingAs($otherOwner);

        $this->patchJson("/api/transactions/{$trx->id}/settle")->assertNotFound();
    }

    public function test_laporan_best_seller_memuat_transaksi_tunai(): void
    {
        $this->createTransaction($this->cash->id, 50000)->assertSuccessful();

        $response = $this->getJson('/api/reports/index?period=daily')->assertSuccessful();

        $names = collect($response->json('data'))->pluck('name');

        $this->assertTrue($names->contains('Beras 1kg'));
    }

    public function test_jumlah_bayar_kurang_tetap_ditolak_untuk_tunai(): void
    {
        $this->createTransaction($this->cash->id, 1000)->assertStatus(400);
    }
}
