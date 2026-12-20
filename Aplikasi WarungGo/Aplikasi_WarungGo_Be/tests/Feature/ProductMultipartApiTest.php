<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Units;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Meniru persis request multipart yang dikirim aplikasi Android saat
 * menyimpan / mengubah produk (termasuk _method=PUT).
 */
class ProductMultipartApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Category $category;
    private Units $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'owner']);
        Store::create(['user_id' => $this->owner->id, 'store_name' => 'Warung Uji']);
        $this->category = Category::create(['name' => 'Makanan']);
        $this->unit = Units::create(['name' => 'Pieces', 'symbol' => 'pcs', 'is_decimal' => false]);

        Sanctum::actingAs($this->owner);
    }

    public function test_tambah_produk_dari_aplikasi_android_berhasil(): void
    {
        $response = $this->post('/api/products', [
            'name' => 'Indomie Goreng',
            'price' => '3500',
            'cost_price' => '3000',
            'stock' => '10',
            'category_id' => (string) $this->category->id,
            'unit_id' => (string) $this->unit->id,
            'image' => UploadedFile::fake()->image('produk.jpg', 100, 100),
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $response->assertJsonPath('success', true);
        $this->assertNotNull($response->json('data'));
        $this->assertSame('Indomie Goreng', $response->json('data.name'));
    }

    public function test_tambah_produk_tanpa_gambar_berhasil(): void
    {
        $response = $this->post('/api/products', [
            'name' => 'Teh Botol',
            'price' => '5000',
            'cost_price' => '4000',
            'stock' => '12',
            'category_id' => (string) $this->category->id,
            'unit_id' => (string) $this->unit->id,
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $this->assertNotNull($response->json('data'));
    }

    public function test_kasir_boleh_menambah_produk_warungnya(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'email' => 'kasir@example.com',
            'owner_id' => $this->owner->id,
        ]);

        Sanctum::actingAs($kasir);

        $response = $this->post('/api/products', [
            'name' => 'Produk Kasir',
            'price' => '2000',
            'cost_price' => '1500',
            'stock' => '4',
            'category_id' => (string) $this->category->id,
            'unit_id' => (string) $this->unit->id,
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $this->assertNotNull($response->json('data'));
    }

    public function test_edit_produk_dengan_spoofing_method_put_berhasil(): void
    {
        // Dibuat lewat API agar store_id ikut terisi seperti produk nyata.
        $created = $this->post('/api/products', [
            'name' => 'Produk Lama',
            'price' => '3000',
            'cost_price' => '2000',
            'stock' => '5',
            'category_id' => (string) $this->category->id,
            'unit_id' => (string) $this->unit->id,
        ], ['Accept' => 'application/json'])->assertCreated();

        $product = Product::findOrFail($created->json('data.id'));

        $response = $this->post("/api/products/{$product->id}", [
            '_method' => 'PUT',
            'name' => 'Produk Baru',
            'price' => '4500',
            'cost_price' => '3500',
            'stock' => '8',
            'category_id' => (string) $this->category->id,
            'unit_id' => (string) $this->unit->id,
        ], ['Accept' => 'application/json']);

        $response->assertSuccessful();
        $response->assertJsonPath('data.name', 'Produk Baru');

        $product->refresh();
        $this->assertSame('Produk Baru', $product->name);
    }
}
