<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Multi-toko: data produk, transaksi, pengeluaran, dan notifikasi harus
 * terpisah per warung, dan staff (co-owner/kasir) mengikuti warung owner
 * yang menambahkannya.
 */
class StoreScopingTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerA;
    private User $ownerB;
    private User $kasirA;
    private Store $storeA;
    private Store $storeB;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerA = User::factory()->create(['role' => 'owner', 'email' => 'ownerA@example.com']);
        $this->storeA = Store::create([
            'user_id' => $this->ownerA->id,
            'store_name' => 'Warung A',
            'address' => 'Jl. A',
        ]);

        $this->ownerB = User::factory()->create(['role' => 'owner', 'email' => 'ownerB@example.com']);
        $this->storeB = Store::create([
            'user_id' => $this->ownerB->id,
            'store_name' => 'Warung B',
            'address' => 'Jl. B',
        ]);

        $this->kasirA = User::factory()->create([
            'role' => 'kasir',
            'email' => 'kasirA@example.com',
            'owner_id' => $this->ownerA->id,
        ]);

        $this->category = Category::create(['name' => 'Sembako']);
    }

    private function productPayload(string $name): array
    {
        return [
            'name' => $name,
            'category_id' => $this->category->id,
            'price' => 10000,
            'cost_price' => 8000,
            'stock' => 20,
            'min_stock' => 2,
        ];
    }

    public function test_store_id_terisi_otomatis_dari_user_yang_login(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->postJson('/api/products', $this->productPayload('Kopi A'))->assertSuccessful();

        $product = Product::withoutGlobalScope('store')->where('name', 'Kopi A')->first();

        $this->assertNotNull($product);
        $this->assertSame($this->storeA->id, (int) $product->store_id);
    }

    public function test_produk_warung_lain_tidak_terlihat(): void
    {
        Sanctum::actingAs($this->ownerA);
        $this->postJson('/api/products', $this->productPayload('Kopi A'))->assertSuccessful();

        Sanctum::actingAs($this->ownerB);
        $this->postJson('/api/products', $this->productPayload('Teh B'))->assertSuccessful();

        $response = $this->getJson('/api/products?per_page=50')->assertSuccessful();
        $names = collect($response->json('data.data'))->pluck('name');

        $this->assertTrue($names->contains('Teh B'));
        $this->assertFalse($names->contains('Kopi A'));
    }

    public function test_produk_warung_lain_tidak_bisa_dibuka_lewat_id(): void
    {
        Sanctum::actingAs($this->ownerA);
        $this->postJson('/api/products', $this->productPayload('Kopi A'))->assertSuccessful();

        $productA = Product::withoutGlobalScope('store')->where('name', 'Kopi A')->firstOrFail();

        Sanctum::actingAs($this->ownerB);
        $this->getJson('/api/products/' . $productA->id)->assertNotFound();
        $this->deleteJson('/api/products/' . $productA->id)->assertNotFound();
    }

    public function test_pengeluaran_dan_transaksi_terpisah_per_warung(): void
    {
        Sanctum::actingAs($this->ownerA);
        $this->postJson('/api/expenses', [
            'title' => 'Beli Gas A',
            'amount' => '1 tabung',
            'total_price' => 25000,
        ])->assertSuccessful();

        $this->postJson('/api/products', $this->productPayload('Kopi A'))->assertSuccessful();
        $productA = Product::withoutGlobalScope('store')->where('name', 'Kopi A')->firstOrFail();
        $methodId = \App\Models\PaymentMethod::query()->value('id')
            ?? \App\Models\PaymentMethod::create(['method_name' => 'Tunai'])->id;

        $this->postJson('/api/transactions', [
            'items' => [['product_id' => $productA->id, 'qty' => 1]],
            'payment_method_id' => $methodId,
            'paid_amount' => 10000,
        ])->assertSuccessful();

        Sanctum::actingAs($this->ownerB);

        $expenses = $this->getJson('/api/expenses')->assertSuccessful()->json('data.data');
        $transactions = $this->getJson('/api/transactions')->assertSuccessful()->json('data.data');

        $this->assertCount(0, $expenses);
        $this->assertCount(0, $transactions);

        // Data tetap tersimpan untuk warung A.
        $this->assertSame(1, Expense::withoutGlobalScope('store')->where('title', 'Beli Gas A')->count());
        $this->assertSame(1, Transaction::withoutGlobalScope('store')->count());
    }

    public function test_kasir_melihat_data_warung_owner_yang_menambahkannya(): void
    {
        Sanctum::actingAs($this->ownerA);
        $this->postJson('/api/products', $this->productPayload('Kopi A'))->assertSuccessful();

        Sanctum::actingAs($this->kasirA);

        $products = $this->getJson('/api/products')->assertSuccessful()->json('data.data');
        $this->assertCount(1, $products);
        $this->assertSame('Kopi A', $products[0]['name']);

        $this->getJson('/api/store')
            ->assertSuccessful()
            ->assertJsonPath('data.store_name', 'Warung A');
    }

    public function test_owner_menambah_kasir_dan_owner_kedua_pada_warung_yang_sama(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->postJson('/api/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'kasir',
            'phone' => '08123456789',
        ])->assertCreated();

        $this->postJson('/api/users', [
            'name' => 'Co Owner',
            'email' => 'coowner@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'owner',
        ])->assertCreated();

        $kasirBaru = User::where('email', 'kasirbaru@example.com')->firstOrFail();
        $coOwner = User::where('email', 'coowner@example.com')->firstOrFail();

        $this->assertSame($this->ownerA->id, (int) $kasirBaru->owner_id);
        $this->assertSame($this->ownerA->id, (int) $coOwner->owner_id);
        $this->assertSame($this->storeA->id, $kasirBaru->resolveStoreId());
        $this->assertSame($this->storeA->id, $coOwner->resolveStoreId());

        // Staff baru langsung melihat warung yang sama.
        Sanctum::actingAs($kasirBaru);
        $this->getJson('/api/store')
            ->assertSuccessful()
            ->assertJsonPath('data.store_name', 'Warung A');
    }

    public function test_kasir_tidak_boleh_mengelola_staff(): void
    {
        Sanctum::actingAs($this->kasirA);

        $this->getJson('/api/users')->assertForbidden();

        $this->postJson('/api/users', [
            'name' => 'Kasir Ilegal',
            'email' => 'ilegal@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'kasir',
        ])->assertForbidden();
    }

    public function test_daftar_staff_hanya_menampilkan_staff_warung_sendiri(): void
    {
        User::factory()->create([
            'role' => 'kasir',
            'email' => 'kasirB@example.com',
            'owner_id' => $this->ownerB->id,
        ]);

        Sanctum::actingAs($this->ownerA);

        $response = $this->getJson('/api/users?per_page=50')->assertSuccessful();
        $emails = collect($response->json('data.data'))->pluck('email');

        $this->assertTrue($emails->contains('kasirA@example.com'));
        $this->assertFalse($emails->contains('kasirB@example.com'));
    }

    public function test_notifikasi_terpisah_per_warung(): void
    {
        Sanctum::actingAs($this->ownerA);
        $this->postJson('/api/expenses', ['title' => 'Gas', 'amount' => '2 tabung', 'total_price' => 1000])->assertSuccessful();

        $this->assertSame(
            0,
            \App\Models\Notification::withoutGlobalScope('store')
                ->where('store_id', $this->storeB->id)
                ->count()
        );

        Sanctum::actingAs($this->ownerB);
        $notifications = $this->getJson('/api/notifications')->assertSuccessful()->json('data.data');

        $this->assertCount(0, $notifications);
    }

    public function test_co_owner_bisa_mengubah_informasi_warung_yang_sama(): void
    {
        $coOwner = User::factory()->create([
            'role' => 'owner',
            'email' => 'coowner2@example.com',
            'owner_id' => $this->ownerA->id,
        ]);

        Sanctum::actingAs($coOwner);

        $this->putJson('/api/store', [
            'store_name' => 'Warung A Baru',
            'address' => 'Jl. A No. 2',
        ])->assertSuccessful();

        $this->assertSame('Warung A Baru', $this->storeA->fresh()->store_name);
        $this->assertSame('Warung B', $this->storeB->fresh()->store_name);
    }
}
