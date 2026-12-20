<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class WebTwoFactorTest extends TestCase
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

    private function fakeTurnstile(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true]),
        ]);
    }

    private function enableTwoFactor(User $user): string
    {
        $secret = app(TwoFactorService::class)->generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => ['ABCDE-12345', 'FGHIJ-67890'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $secret;
    }

    public function test_login_dengan_2fa_diarahkan_ke_halaman_challenge(): void
    {
        $this->fakeTurnstile();

        $user = User::factory()->create([
            'role' => 'owner',
            'password' => 'password',
        ]);

        $this->enableTwoFactor($user);

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_challenge_totp_valid_login_ke_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $secret = $this->enableTwoFactor($user);
        $code = (new Google2FA())->getCurrentOtp($secret);

        $response = $this
            ->withSession(['2fa:user:id' => $user->id, '2fa:remember' => false])
            ->post(route('two-factor.verify'), ['code' => $code]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_bisa_dipakai_sekali(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $this->enableTwoFactor($user);

        $response = $this
            ->withSession(['2fa:user:id' => $user->id])
            ->post(route('two-factor.verify'), ['code' => 'abcde-12345']);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->assertSame(['FGHIJ-67890'], $user->fresh()->two_factor_recovery_codes);

        // Kode yang sudah dipakai tidak boleh berhasil lagi.
        $this->post(route('logout'));

        $second = $this
            ->withSession(['2fa:user:id' => $user->id])
            ->post(route('two-factor.verify'), ['code' => 'ABCDE-12345']);

        $second->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_halaman_profil_menampilkan_qr_saat_setup_2fa(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $secret = app(TwoFactorService::class)->generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => ['ABCDE-12345'],
            'two_factor_confirmed_at' => null,
        ])->save();

        $response = $this->actingAs($user)->get(route('profile'));

        $response->assertOk();
        $response->assertSee('Scan QR Code ini dengan Google Authenticator');
        $response->assertSee($secret);
        $response->assertSee('<svg', false);
    }

    public function test_settings_menampilkan_status_2fa_aktif(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->enableTwoFactor($user);

        $response = $this->actingAs($user)->get(route('settings'));

        $response->assertOk();
        $response->assertSee('Aktif');
        $response->assertSee('Kelola');
    }

    public function test_disable_2fa_wajib_password_benar(): void
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'password' => 'password',
        ]);
        $this->enableTwoFactor($user);

        $this->actingAs($user)
            ->delete(route('settings.2fa.disable'), ['current_password' => 'salah'])
            ->assertSessionHasErrors('current_password');

        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);

        $this->actingAs($user)
            ->delete(route('settings.2fa.disable'), ['current_password' => 'password'])
            ->assertRedirect(route('profile') . '#two-factor');

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }
}
