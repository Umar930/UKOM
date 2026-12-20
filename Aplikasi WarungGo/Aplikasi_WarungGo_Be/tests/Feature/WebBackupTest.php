<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Units;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebBackupTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(User $owner, string $name): Product
    {
        $storeId = Store::where('user_id', $owner->id)->value('id');

        return Product::create([
            'store_id' => $storeId,
            'category_id' => Category::create(['name' => 'Umum'])->id,
            'unit_id' => Units::create(['name' => 'Pieces', 'symbol' => 'pcs'])->id,
            'name' => $name,
            'price' => 10000,
            'cost_price' => 8000,
            'stock' => 5,
            'min_stock' => 1,
        ]);
    }

    public function test_owner_hanya_mendapat_backup_warungnya_sendiri(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'email' => 'a@example.com']);
        $storeA = Store::create(['user_id' => $ownerA->id, 'store_name' => 'Warung A']);
        $ownerB = User::factory()->create(['role' => 'owner', 'email' => 'b@example.com']);
        Store::create(['user_id' => $ownerB->id, 'store_name' => 'Warung B']);

        $this->makeProduct($ownerA, 'Produk Warung A');
        $this->makeProduct($ownerB, 'Produk Warung B');

        $response = $this->actingAs($ownerA)->get(route('settings.backup'));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Produk Warung A', $content);
        $this->assertStringNotContainsString('Produk Warung B', $content);
        $this->assertStringContainsString('"scope": "store"', $content);
    }

    public function test_admin_mendapat_backup_global(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'email' => 'a@example.com']);
        Store::create(['user_id' => $ownerA->id, 'store_name' => 'Warung A']);
        $ownerB = User::factory()->create(['role' => 'owner', 'email' => 'b@example.com']);
        Store::create(['user_id' => $ownerB->id, 'store_name' => 'Warung B']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@example.com']);

        $this->makeProduct($ownerA, 'Produk Warung A');
        $this->makeProduct($ownerB, 'Produk Warung B');

        $response = $this->actingAs($admin)->get(route('settings.backup'));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Produk Warung A', $content);
        $this->assertStringContainsString('Produk Warung B', $content);
        $this->assertStringContainsString('"scope": "global"', $content);
    }

    public function test_kasir_ditolak_dengan_403(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Store::create(['user_id' => $owner->id, 'store_name' => 'Warung A']);
        $kasir = User::factory()->create(['role' => 'kasir', 'owner_id' => $owner->id]);

        $this->actingAs($kasir)->get(route('settings.backup'))->assertForbidden();
    }
}
