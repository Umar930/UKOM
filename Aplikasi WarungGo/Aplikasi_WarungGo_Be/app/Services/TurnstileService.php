<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi Cloudflare Turnstile (captcha) di sisi server.
 *
 * Token dari widget hanya bisa dipakai sekali dan berlaku maksimal 300 detik,
 * sehingga selalu diverifikasi ulang setiap request login.
 */
class TurnstileService
{
    /**
     * Verifikasi token captcha ke endpoint siteverify Cloudflare.
     */
    public static function verify(?string $token, ?string $ip = null): bool
    {
        $secret = config('services.turnstile.secret_key');

        if (blank($secret)) {
            Log::warning('Turnstile: TURNSTILE_SECRET_KEY belum dikonfigurasi.');

            return false;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(config('services.turnstile.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            if ($response->failed()) {
                Log::error('Turnstile: request siteverify gagal (HTTP ' . $response->status() . ').');

                return false;
            }

            $result = $response->json();
            $success = (bool) ($result['success'] ?? false);

            if (! $success) {
                Log::warning('Turnstile: verifikasi gagal.', [
                    'error_codes' => $result['error-codes'] ?? [],
                ]);
            }

            return $success;
        } catch (\Throwable $e) {
            Log::error('Turnstile: exception saat verifikasi - ' . $e->getMessage());

            return false;
        }
    }
}
