<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /**
     * Mulai setup 2FA: buat secret baru + 8 recovery code.
     * two_factor_confirmed_at sengaja belum diisi sampai user memasukkan
     * kode 6 digit pertama dari aplikasi authenticator.
     */
    public function enable(Request $request)
    {
        $user = $request->user();

        if ($user->hasEnabledTwoFactor()) {
            return redirect()->to(route('profile') . '#two-factor')
                ->with('error', 'Two-Factor Authentication sudah aktif untuk akun ini.');
        }

        $secret = $this->twoFactor->generateSecret();
        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->to(route('profile') . '#two-factor')
            ->with('success', 'Scan QR Code dengan Google Authenticator, lalu masukkan kode 6 digit untuk mengaktifkan 2FA.');
    }

    /**
     * Konfirmasi kode TOTP pertama dan aktifkan 2FA.
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => 'Kode 6 digit dari aplikasi authenticator wajib diisi.',
        ]);

        $user = $request->user();

        if (! $user->two_factor_secret) {
            return redirect()->to(route('profile') . '#two-factor')
                ->with('error', 'Sesi setup 2FA tidak ditemukan. Silakan mulai lagi.');
        }

        if (! $this->twoFactor->verify($user->two_factor_secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'Kode 2FA tidak valid. Pastikan waktu perangkat Anda benar dan coba lagi.',
            ]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return redirect()->to(route('profile') . '#two-factor')
            ->with('success', 'Two-Factor Authentication berhasil diaktifkan.')
            ->with('two_factor_recovery_codes', $user->recoveryCodes());
    }

    /**
     * Nonaktifkan 2FA (wajib password saat ini).
     */
    public function disable(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi untuk menonaktifkan 2FA.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->to(route('profile') . '#two-factor')
            ->with('success', 'Two-Factor Authentication berhasil dinonaktifkan.');
    }

    /**
     * Halaman challenge setelah login dengan 2FA aktif.
     */
    public function showChallenge(Request $request)
    {
        if (! $request->session()->has('2fa:user:id')) {
            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi 2FA tidak ditemukan. Silakan login ulang.');
        }

        return view('pages.auth.two-factor-challenge');
    }

    /**
     * Verifikasi kode TOTP atau recovery code sekali pakai.
     */
    public function verifyChallenge(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => 'Masukkan kode 6 digit atau recovery code.',
        ]);

        $userId = $request->session()->get('2fa:user:id');

        if (! $userId) {
            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi 2FA sudah berakhir. Silakan login ulang.');
        }

        $user = User::find($userId);

        if (! $user || ! $user->hasEnabledTwoFactor()) {
            $request->session()->forget(['2fa:user:id', '2fa:remember']);

            return redirect()->route('login')
                ->with('error', 'Akun tidak ditemukan atau 2FA sudah tidak aktif. Silakan login ulang.');
        }

        $input = preg_replace('/\s+/', '', (string) $request->input('code'));
        $isValid = false;

        if (preg_match('/^\d{6}$/', $input)) {
            $isValid = $this->twoFactor->verify($user->two_factor_secret, $input);
        } else {
            $remainingCodes = $this->twoFactor->consumeRecoveryCode($user->recoveryCodes(), $input);

            if ($remainingCodes !== null) {
                $user->forceFill(['two_factor_recovery_codes' => $remainingCodes])->save();
                $isValid = true;
            }
        }

        if (! $isValid) {
            throw ValidationException::withMessages([
                'code' => 'Kode 2FA atau recovery code tidak valid. Silakan coba lagi.',
            ]);
        }

        $remember = (bool) $request->session()->get('2fa:remember', false);

        $request->session()->forget(['2fa:user:id', '2fa:remember']);

        Auth::loginUsingId($user->id, $remember);
        $request->session()->regenerate();

        ActivityLogger::log('user.login', 'Login ke web panel dengan verifikasi 2FA', user: $user);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Keluar dari seluruh sesi/browser lain + cabut token API.
     */
    public function logoutOtherDevices(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
        ]);

        if (! Hash::check($request->input('current_password'), $request->user()->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        // Hapus sesi web lain di tabel sessions.
        Auth::logoutOtherDevices($request->input('current_password'));

        // Cabut token API (aplikasi Android) milik user ini.
        $request->user()->tokens()->delete();

        ActivityLogger::log(
            'user.logout_other_devices',
            'Mengeluarkan semua perangkat lain (web + aplikasi Android)',
            user: $request->user()
        );

        return redirect()->back()
            ->with('success', 'Semua perangkat lain berhasil dikeluarkan. Silakan login ulang di perangkat tersebut.');
    }
}
