<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Layanan Two-Factor Authentication berbasis TOTP (RFC 6238).
 *
 * Secret disimpan terenkripsi oleh cast pada model User, recovery code
 * disimpan sebagai array JSON terenkripsi, dan QR Code dirender sebagai SVG
 * langsung di server (tidak membutuhkan layanan pihak ketiga).
 */
class TwoFactorService
{
    public function google2fa(): Google2FA
    {
        return new Google2FA();
    }

    public function generateSecret(): string
    {
        return $this->google2fa()->generateSecretKey();
    }

    /**
     * Verifikasi 6 digit kode TOTP (memberi toleransi 1 langkah waktu).
     */
    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if ($secret === '' || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        return $this->google2fa()->verifyKey($secret, $code, 1) !== false;
    }

    /**
     * URL otpauth:// yang bisa dipindai aplikasi authenticator.
     */
    public function otpauthUrl(User $user, string $secret): string
    {
        $issuer = config('app.name', 'WarungGo');
        $label = $issuer . ':' . $user->email;

        return 'otpauth://totp/' . rawurlencode($label)
            . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }

    /**
     * Render QR Code inline berupa SVG.
     */
    public function qrCodeSvg(User $user, string $secret): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(320, 1),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($this->otpauthUrl($user, $secret));
    }

    /**
     * Buat kode pemulihan darurat sekali pakai (format XXXXX-XXXXX).
     *
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5)) . '-' . strtoupper(Str::random(5));
        }

        return $codes;
    }

    /**
     * Cocokkan kode pemulihan (case-insensitive). Mengembalikan sisa kode
     * bila cocok, atau null bila tidak ada yang cocok.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>|null
     */
    public function consumeRecoveryCode(array $codes, string $input): ?array
    {
        $normalizedInput = strtoupper(trim($input));

        foreach ($codes as $index => $code) {
            if (strtoupper(trim((string) $code)) === $normalizedInput) {
                unset($codes[$index]);

                return array_values($codes);
            }
        }

        return null;
    }
}
