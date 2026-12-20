<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);
    }

    private function fakeTurnstile(bool $success = true): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => $success]),
        ]);
    }

    public function test_owner_bisa_register_dengan_data_warung(): void
    {
        $this->fakeTurnstile();

        $response = $this->from(route('register'))->post(route('register.submit'), [
            'role' => 'owner',
            'name' => 'Pemilik Warung',
            'email' => 'ownerbaru@example.com',
            'phone' => '08123456789',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'store_name' => 'Warung Baru',
            'store_address' => 'Jl. Baru No. 1',
            'store_phone' => '08123456789',
            'store_category' => 'Toko Kelontong & Sembako',
            'operational_hours' => '07.00 - 21.00',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'ownerbaru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('owner', $user->role);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('stores', [
            'user_id' => $user->id,
            'store_name' => 'Warung Baru',
        ]);
    }

    public function test_admin_bisa_register_tanpa_data_warung(): void
    {
        $this->fakeTurnstile();

        $response = $this->from(route('register'))->post(route('register.submit'), [
            'role' => 'admin',
            'name' => 'Admin Baru',
            'email' => 'adminbaru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'adminbaru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('admin', $user->role);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, Store::where('user_id', $user->id)->count());
    }

    public function test_register_ditolak_tanpa_captcha(): void
    {
        $response = $this->from(route('register'))->post(route('register.submit'), [
            'role' => 'admin',
            'name' => 'Admin Baru',
            'email' => 'adminbaru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseMissing('users', ['email' => 'adminbaru@example.com']);
        $this->assertGuest();
    }

    public function test_owner_wajib_mengisi_nama_warung(): void
    {
        $this->fakeTurnstile();

        $response = $this->from(route('register'))->post(route('register.submit'), [
            'role' => 'owner',
            'name' => 'Pemilik Warung',
            'email' => 'ownerbaru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertSessionHasErrors('store_name');
        $this->assertDatabaseMissing('users', ['email' => 'ownerbaru@example.com']);
    }

    public function test_role_kasir_tidak_bisa_didaftarkan_dari_web(): void
    {
        $this->fakeTurnstile();

        $response = $this->from(route('register'))->post(route('register.submit'), [
            'role' => 'kasir',
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'kasirbaru@example.com']);
    }
}
