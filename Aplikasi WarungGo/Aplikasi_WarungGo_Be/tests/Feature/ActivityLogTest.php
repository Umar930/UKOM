<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Audit trail mini untuk dashboard admin: login/logout (web & android),
 * pendaftaran, reset password, dan aksi manajemen admin.
 */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
            'services.recaptcha.secret_key' => null,
            'services.recaptcha.api_key_web' => 'AIzaSyDummyKeyForTesting',
            'services.recaptcha.site_key' => '6LcDummySiteKey',
            'services.recaptcha.project_id' => 'warunggo-test',
            'services.recaptcha.min_score' => 0,
        ]);

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true]),
            'recaptchaenterprise.googleapis.com/*' => Http::response([
                'tokenProperties' => ['valid' => true, 'invalidReason' => 'INVALID_REASON_UNSPECIFIED'],
                'riskAnalysis' => ['score' => 0.9, 'reasons' => []],
            ]),
        ]);
    }

    public function test_login_web_mencatat_aktivitas(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'token-uji',
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'user.login')->first();

        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('web', $log->app);
        $this->assertSame('Web Panel', $log->appLabel());
    }

    public function test_logout_web_mencatat_aktivitas(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user.logout',
            'app' => 'web',
        ]);
    }

    public function test_login_android_mencatat_aktivitas_dengan_sumber_android(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'captcha_token' => 'token-uji',
        ])->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user.login',
            'app' => 'android',
        ]);
    }

    public function test_logout_android_mencatat_aktivitas(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $token = $user->createToken('uji')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/logout')
            ->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user.logout',
            'app' => 'android',
        ]);
    }

    public function test_aksi_manajemen_admin_tercatat_di_audit_trail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Minuman Dingin']);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'category.created',
            'actor_role' => 'admin',
            'actor_name' => $admin->name,
            'app' => 'web',
        ]);

        $this->assertStringContainsString(
            'Minuman Dingin',
            ActivityLog::where('action', 'category.created')->value('description')
        );
    }

    public function test_dashboard_admin_menampilkan_feed_aktivitas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name' => 'Umum']);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Kategori Feed']);
        $this->actingAs($admin)->get(route('dashboard'))->assertSuccessful();

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertSee('Aktivitas Terakhir');
        $response->assertSee('Menambahkan kategori: Kategori Feed');
        $response->assertSee('Web Panel');
    }
}
