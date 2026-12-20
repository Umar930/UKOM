<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi Google reCAPTCHA di sisi server.
 *
 * Dipakai untuk captcha pada Login, Register, dan Lupa Password aplikasi Android.
 * Token dari widget hanya berlaku sekali (single use) dan maksimal 2 menit,
 * jadi setiap request harus diverifikasi ulang.
 *
 * Dua mode verifikasi yang didukung:
 * 1. reCAPTCHA Enterprise (default) -> memakai "API key web" (AIza...) + project id
 *    untuk memanggil endpoint assessments milik Google Cloud.
 * 2. reCAPTCHA classic (siteverify) -> dipakai jika GOOGLE_RECAPTCHA_SECRET_KEY diisi.
 *
 * Catatan penting soal skor risiko (riskAnalysis.score):
 * Site key aplikasi ini adalah key reCAPTCHA Enterprise untuk platform Android.
 * Google selalu memberi skor rendah (mis. 0.1) untuk build development, emulator,
 * atau aplikasi yang fingerprint signing-nya belum didaftarkan pada site key,
 * WALAU tokennya sah dan user benar-benar manusia. Karena aplikasi memakai
 * captcha eksplisit (user wajib mencentang "Saya bukan robot"), token yang valid
 * sudah cukup untuk meloloskan request. Ambang skor hanya dipakai bila
 * GOOGLE_RECAPTCHA_MIN_SCORE diisi secara eksplisit (> 0).
 */
class RecaptchaService
{
    /**
     * Verifikasi token captcha dari aplikasi.
     */
    public static function verify(?string $token, ?string $ip = null): bool
    {
        if (blank($token)) {
            return false;
        }

        $secret = config('services.recaptcha.secret_key');

        // Mode klasik: https://www.google.com/recaptcha/api/siteverify
        if (filled($secret)) {
            return self::verifyClassic($token, $secret, $ip);
        }

        // Mode Enterprise: butuh API key web + project id.
        return self::verifyEnterprise($token, $ip);
    }

    /**
     * Verifikasi mode klasik (secret key reCAPTCHA v2/v3).
     */
    private static function verifyClassic(string $token, string $secret, ?string $ip): bool
    {
        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(config('services.recaptcha.verify_url'), array_filter([
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            if ($response->failed()) {
                Log::error('reCAPTCHA: request siteverify gagal (HTTP ' . $response->status() . ').');

                return false;
            }

            $result = $response->json();
            $success = (bool) ($result['success'] ?? false);

            if (! $success) {
                Log::warning('reCAPTCHA: verifikasi classic gagal.', [
                    'error_codes' => $result['error-codes'] ?? [],
                ]);
            }

            return $success;
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA: exception saat verifikasi classic - ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Verifikasi mode reCAPTCHA Enterprise memakai API key web.
     */
    private static function verifyEnterprise(string $token, ?string $ip): bool
    {
        $apiKey    = config('services.recaptcha.api_key_web');
        $projectId = config('services.recaptcha.project_id');
        $siteKey   = config('services.recaptcha.site_key');

        if (blank($apiKey) || blank($projectId) || blank($siteKey)) {
            Log::warning('reCAPTCHA: GOOGLE_RECAPTCHA_API_KEY_WEB / SITE_KEY / PROJECT_ID belum dikonfigurasi.');

            return false;
        }

        try {
            $url = rtrim(config('services.recaptcha.enterprise_url'), '/')
                . '/projects/' . $projectId . '/assessments';

            $event = array_filter([
                'token'          => $token,
                'siteKey'        => $siteKey,
                'userIpAddress'  => $ip,
            ]);

            $response = Http::withQueryParameters(['key' => $apiKey])
                ->timeout(10)
                ->acceptJson()
                ->post($url, ['event' => $event]);

            if ($response->failed()) {
                Log::error('reCAPTCHA: request assessments gagal (HTTP ' . $response->status() . ').', [
                    'body' => \Illuminate\Support\Str::limit((string) $response->body(), 500),
                ]);

                return false;
            }

            $result     = $response->json();
            $properties = $result['tokenProperties'] ?? [];
            $valid      = (bool) ($properties['valid'] ?? false);
            $score      = $result['riskAnalysis']['score'] ?? null;

            if (! $valid) {
                Log::warning('reCAPTCHA: token enterprise tidak valid.', [
                    'invalid_reason' => $properties['invalidReason'] ?? null,
                    'action' => $properties['action'] ?? null,
                    'hostname' => $properties['hostname'] ?? null,
                ]);

                return false;
            }

            // Token sah = user sudah menyelesaikan captcha. Skor hanya dicatat,
            // tidak dipakai sebagai penentu kecuali ambangnya diisi manual.
            Log::info('reCAPTCHA: token enterprise valid.', [
                'score' => $score,
                'action' => $properties['action'] ?? null,
                'reasons' => $result['riskAnalysis']['reasons'] ?? [],
            ]);

            $minScore = (float) config('services.recaptcha.min_score', 0);

            if ($minScore > 0 && $score !== null && (float) $score < $minScore) {
                Log::warning('reCAPTCHA: skor risiko di bawah ambang minimal (GOOGLE_RECAPTCHA_MIN_SCORE).', [
                    'score' => $score,
                    'min_score' => $minScore,
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA: exception saat verifikasi enterprise - ' . $e->getMessage());

            return false;
        }
    }
}
