<?php

namespace Tests\Feature;

use App\Mail\SendOtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Lupa password pada Web Admin Panel (3 langkah):
 * 1. email + captcha Cloudflare Turnstile -> kirim OTP
 * 2. verifikasi OTP
 * 3. password baru (beda dari password lama + konfirmasi)
 */
class WebForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'email' => 'owner@example.com',
            'password' => 'PasswordLama123',
        ]);
    }

    private function fakeCaptcha(bool $success = true): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => $success]),
        ]);
    }

    public function test_halaman_lupa_password_bisa_dibuka(): void
    {
        $this->get(route('password.request'))->assertSuccessful();
    }

    public function test_kirim_otp_ditolak_tanpa_captcha(): void
    {
        Mail::fake();

        $response = $this->post(route('password.email'), ['email' => 'owner@example.com']);

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseCount('otps', 0);
        Mail::assertNothingSent();
    }

    public function test_kirim_otp_ditolak_bila_captcha_tidak_valid(): void
    {
        Mail::fake();
        $this->fakeCaptcha(false);

        $response = $this->post(route('password.email'), [
            'email' => 'owner@example.com',
            'cf-turnstile-response' => 'token-palsu',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
        Mail::assertNothingSent();
    }

    public function test_email_tidak_terdaftar_ditolak(): void
    {
        Mail::fake();
        $this->fakeCaptcha();

        $response = $this->post(route('password.email'), [
            'email' => 'tidakada@example.com',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_kasir_tidak_bisa_reset_lewat_web(): void
    {
        Mail::fake();
        $this->fakeCaptcha();

        User::factory()->create(['role' => 'kasir', 'email' => 'kasir@example.com']);

        $response = $this->post(route('password.email'), [
            'email' => 'kasir@example.com',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_kirim_otp_berhasil_dan_membuat_kode(): void
    {
        Mail::fake();
        $this->fakeCaptcha();

        $response = $this->post(route('password.email'), [
            'email' => 'owner@example.com',
            'cf-turnstile-response' => 'token-valid',
        ]);

        $response->assertRedirect(route('password.verify'));
        $response->assertSessionHas('forgot_email', 'owner@example.com');

        $this->assertDatabaseCount('otps', 1);
        $otp = Otp::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('forgot_password', $otp->user_data['type']);

        Mail::assertSent(SendOtpMail::class);
    }

    public function test_verifikasi_otp_salah_ditolak(): void
    {
        Otp::create([
            'email' => 'owner@example.com',
            'otp_code' => 123456,
            'user_data' => ['type' => 'forgot_password', 'user_id' => $this->owner->id],
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession(['forgot_email' => 'owner@example.com'])
            ->post(route('password.verify.submit'), ['otp_code' => '654321']);

        $response->assertSessionHasErrors('otp_code');
        $response->assertSessionMissing('forgot_token');
    }

    public function test_otp_kedaluwarsa_ditolak(): void
    {
        Otp::create([
            'email' => 'owner@example.com',
            'otp_code' => 123456,
            'user_data' => ['type' => 'forgot_password', 'user_id' => $this->owner->id],
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->withSession(['forgot_email' => 'owner@example.com'])
            ->post(route('password.verify.submit'), ['otp_code' => '123456']);

        $response->assertSessionHasErrors('otp_code');
    }

    public function test_verifikasi_otp_benar_lanjut_ke_langkah_password_baru(): void
    {
        Otp::create([
            'email' => 'owner@example.com',
            'otp_code' => 123456,
            'user_data' => ['type' => 'forgot_password', 'user_id' => $this->owner->id],
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession(['forgot_email' => 'owner@example.com'])
            ->post(route('password.verify.submit'), ['otp_code' => '123456']);

        $response->assertRedirect(route('password.reset'));
        $response->assertSessionHas('forgot_token');
    }

    public function test_password_baru_tidak_boleh_sama_dengan_password_lama(): void
    {
        $this->prepareResetSession();

        $response = $this->withSession($this->resetSession())
            ->post(route('password.update'), [
                'password' => 'PasswordLama123',
                'password_confirmation' => 'PasswordLama123',
            ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('PasswordLama123', $this->owner->fresh()->password));
    }

    public function test_konfirmasi_password_harus_cocok(): void
    {
        $this->prepareResetSession();

        $response = $this->withSession($this->resetSession())
            ->post(route('password.update'), [
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru456',
            ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_reset_password_berhasil(): void
    {
        $this->prepareResetSession();

        $response = $this->withSession($this->resetSession())
            ->post(route('password.update'), [
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru123', $this->owner->fresh()->password));
        $this->assertDatabaseCount('otps', 0);
    }

    public function test_reset_password_tanpa_sesi_ditolak(): void
    {
        $response = $this->post(route('password.update'), [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);

        $response->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('PasswordLama123', $this->owner->fresh()->password));
    }

    /** Buat OTP + token reset untuk langkah 3. */
    private function prepareResetSession(string $token = 'reset-token-uji'): void
    {
        Otp::updateOrCreate(
            ['email' => 'owner@example.com'],
            [
                'otp_code' => 123456,
                'user_data' => ['type' => 'forgot_password', 'reset_token' => $token],
                'expires_at' => now()->addMinutes(10),
            ]
        );
    }

    private function resetSession(string $token = 'reset-token-uji'): array
    {
        return [
            'forgot_email' => 'owner@example.com',
            'forgot_token' => $token,
        ];
    }
}
