<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regresi captcha aplikasi Android (reCAPTCHA Enterprise).
 *
 * Bug yang dijaga: token sah dari SDK Android selalu mendapat
 * riskAnalysis.score sangat rendah (0.1) karena build development /
 * fingerprint signing belum terdaftar pada site key. Sebelumnya backend
 * menolak token tersebut, sehingga login/register/kirim OTP selalu gagal
 * dengan pesan "Verifikasi captcha tidak valid atau sudah kedaluwarsa".
 */
class ApiRecaptchaLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.recaptcha.secret_key' => null,
            'services.recaptcha.api_key_web' => 'AIzaSyDummyKeyForTesting',
            'services.recaptcha.site_key' => '6LcDummySiteKey',
            'services.recaptcha.project_id' => 'warunggo-test',
            'services.recaptcha.min_score' => 0,
        ]);
    }

    private function fakeAssessment(array $overrides = []): void
    {
        Http::fake([
            'recaptchaenterprise.googleapis.com/*' => Http::response(array_replace_recursive([
                'tokenProperties' => [
                    'valid' => true,
                    'invalidReason' => 'INVALID_REASON_UNSPECIFIED',
                    'action' => 'LOGIN',
                    'createTime' => now()->toIso8601String(),
                ],
                'riskAnalysis' => [
                    'score' => 0.1,
                    'reasons' => [],
                ],
            ], $overrides)),
        ]);
    }

    public function test_login_mobile_berhasil_walau_skor_captcha_rendah(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $this->fakeAssessment();

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'captcha_token' => 'token-android-valid',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_mobile_gagal_jika_token_captcha_tidak_valid(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $this->fakeAssessment([
            'tokenProperties' => ['valid' => false, 'invalidReason' => 'EXPIRED'],
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'captcha_token' => 'token-kedaluwarsa',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('captcha_token');
    }

    public function test_ambang_skor_tetap_dihormati_bila_diisi_manual(): void
    {
        config(['services.recaptcha.min_score' => 0.5]);

        $user = User::factory()->create(['role' => 'owner']);
        $this->fakeAssessment();

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'captcha_token' => 'token-android-valid',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('captcha_token');
    }

    public function test_captcha_wajib_dikirim(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('captcha_token');
    }
}
