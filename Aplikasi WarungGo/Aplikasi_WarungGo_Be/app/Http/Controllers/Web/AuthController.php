<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\SendOtpMail;
use App\Models\Otp;
use App\Models\Store;
use App\Models\User;
use App\Services\TurnstileService;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Pastikan session dimulai agar cookie session terkirim pada kunjungan pertama
        session()->start();

        return view('pages.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // 1. Validasi captcha Cloudflare Turnstile SEBELUM kredensial diperiksa.
        //    Jika user mengisi email & password tapi belum mencentang captcha,
        //    login ditolak dan peringatan dikirim kembali ke form.
        $captchaToken = $request->input('cf-turnstile-response');

        if (blank($captchaToken)) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Login gagal. Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
            ]);
        }

        if (! TurnstileService::verify($captchaToken, $request->ip())) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->role === 'kasir') {
            throw ValidationException::withMessages([
                'email' => ['Akses ditolak. Kasir tidak dapat login ke Web Admin.'],
            ]);
        }

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        // Jika 2FA aktif, jangan langsung membuat sesi login utama.
        if ($user->two_factor_confirmed_at !== null) {
            $request->session()->put([
                '2fa:user:id' => $user->id,
                '2fa:remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->forget(['2fa:user:id', '2fa:remember']);

        Auth::login($user, $request->boolean('remember'));

        ActivityLogger::log('user.login', 'Login ke web panel', user: $user);

        return redirect()->intended(route('dashboard'));
    }

    // =====================================================================
    // REGISTER (owner 2 langkah seperti aplikasi Android, admin 1 langkah)
    //   1) data diri + role + captcha Cloudflare Turnstile
    //   2) khusus owner: informasi warung
    // =====================================================================

    public function showRegisterForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['owner', 'admin'])],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
            // Informasi warung hanya wajib untuk owner.
            'store_name' => ['required_if:role,owner', 'nullable', 'string', 'max:150'],
            'store_address' => ['nullable', 'string'],
            'store_phone' => ['nullable', 'string', 'max:20'],
            'store_category' => ['nullable', 'string', 'max:100'],
            'operational_hours' => ['nullable', 'string', 'max:100'],
        ], [
            'role.required' => 'Pilih jenis akun terlebih dahulu',
            'role.in' => 'Jenis akun harus owner atau admin',
            'name.required' => 'Nama lengkap wajib diisi',
            'name.max' => 'Nama lengkap maksimal 100 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'store_name.required_if' => 'Nama warung wajib diisi untuk akun owner',
            'store_name.max' => 'Nama warung maksimal 150 karakter',
        ]);

        // Captcha Cloudflare Turnstile wajib & diverifikasi sebelum akun dibuat.
        $captchaToken = $request->input('cf-turnstile-response');

        if (blank($captchaToken)) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
            ]);
        }

        if (! TurnstileService::verify($captchaToken, $request->ip())) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.',
            ]);
        }

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
            ]);

            // Web register tidak memakai OTP, akun langsung aktif.
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($validated['role'] === User::ROLE_OWNER) {
                Store::create([
                    'user_id' => $user->id,
                    'store_name' => $validated['store_name'],
                    'address' => $validated['store_address'] ?? null,
                    'phone' => $validated['store_phone'] ?? ($validated['phone'] ?? null),
                    'category' => $validated['store_category'] ?? null,
                    'operational_hours' => $validated['operational_hours'] ?? null,
                ]);
            }

            return $user;
        });

        // Beri tahu admin lain bahwa ada akun baru (tanpa menggagalkan registrasi).
        try {
            $admins = User::where('role', User::ROLE_ADMIN)
                ->where('id', '!=', $user->id)
                ->get();

            foreach ($admins as $admin) {
                \App\Models\Notification::createUserAlertNotification($admin, $user, 'added');
            }
        } catch (\Exception $e) {
            Log::warning('Gagal membuat notifikasi registrasi: ' . $e->getMessage());
        }

        Auth::login($user);

        ActivityLogger::log(
            'user.register',
            'Mendaftar sebagai ' . ucfirst($user->role) . ' dari web panel',
            user: $user
        );

        return redirect()->route('dashboard')->with('success', 'Registrasi berhasil. Selamat datang di WarungGo!');
    }

    // =====================================================================
    // LUPA PASSWORD (3 langkah, sama seperti aplikasi Android)
    //   1) email + captcha Cloudflare Turnstile -> kirim OTP
    //   2) verifikasi kode OTP
    //   3) password baru (kekuatan password + konfirmasi + beda dari lama)
    // =====================================================================

    public function showForgotPasswordForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.auth.forgot-password');
    }

    /**
     * Langkah 1: verifikasi captcha lalu kirim kode OTP ke email.
     */
    public function sendForgotPasswordOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
        ]);

        // Captcha Cloudflare Turnstile wajib & diverifikasi sebelum OTP dikirim.
        $captchaToken = $request->input('cf-turnstile-response');

        if (blank($captchaToken)) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
            ]);
        }

        if (! TurnstileService::verify($captchaToken, $request->ip())) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.',
            ]);
        }

        $email = strtolower(trim((string) $request->email));
        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak terdaftar dalam sistem.',
            ]);
        }

        if ($user->role === 'kasir') {
            throw ValidationException::withMessages([
                'email' => 'Akun kasir tidak dapat login ke Web Admin. Gunakan aplikasi Android untuk reset password.',
            ]);
        }

        $otpCode = random_int(100000, 999999);

        Otp::updateOrCreate(
            ['email' => $email],
            [
                'otp_code' => $otpCode,
                'user_data' => ['type' => 'forgot_password', 'user_id' => $user->id],
                'expires_at' => Carbon::now()->addMinutes(5),
            ]
        );

        try {
            Mail::to($email)->send(new SendOtpMail($otpCode, 'forgot_password'));
        } catch (\Exception $e) {
            Log::error('Gagal mengirim OTP reset password: ' . $e->getMessage());

            throw ValidationException::withMessages([
                'email' => 'Gagal mengirim email OTP. Silakan coba beberapa saat lagi.',
            ]);
        }

        $request->session()->put('forgot_email', $email);
        $request->session()->forget(['forgot_token', 'forgot_verified_at']);

        return redirect()->route('password.verify')->with('status', 'Kode OTP telah dikirim ke ' . $email . '. Kode berlaku 5 menit.');
    }

    /**
     * Langkah 2: halaman verifikasi OTP.
     */
    public function showVerifyOtpForm(Request $request)
    {
        $email = $request->session()->get('forgot_email');

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Silakan mulai dari langkah pertama (masukkan email).']);
        }

        return view('pages.auth.verify-otp', ['email' => $email]);
    }

    /**
     * Langkah 2: verifikasi kode OTP dan terbitkan token reset sementara.
     */
    public function verifyForgotPasswordOtp(Request $request)
    {
        $email = $request->session()->get('forgot_email');

        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset password tidak ditemukan. Silakan mulai ulang.']);
        }

        $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Kode OTP wajib diisi',
            'otp_code.digits' => 'Kode OTP harus 6 digit angka',
        ]);

        $otp = Otp::where('email', $email)->first();

        if (! $otp || ! hash_equals((string) $otp->otp_code, (string) $request->otp_code)) {
            throw ValidationException::withMessages(['otp_code' => 'Kode OTP salah']);
        }

        if (($otp->user_data['type'] ?? '') !== 'forgot_password') {
            throw ValidationException::withMessages(['otp_code' => 'Kode OTP tidak valid untuk reset password']);
        }

        if (Carbon::now()->isAfter($otp->expires_at)) {
            throw ValidationException::withMessages(['otp_code' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.']);
        }

        $resetToken = Str::random(60);

        $otp->update([
            'user_data' => ['type' => 'forgot_password', 'reset_token' => $resetToken],
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        $request->session()->put('forgot_token', $resetToken);
        $request->session()->put('forgot_verified_at', Carbon::now()->timestamp);

        return redirect()->route('password.reset')->with('status', 'Kode OTP benar. Silakan buat password baru.');
    }

    /**
     * Langkah 3: halaman input password baru.
     */
    public function showResetPasswordForm(Request $request)
    {
        $email = $request->session()->get('forgot_email');
        $token = $request->session()->get('forgot_token');

        if (! $email || ! $token) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset password tidak ditemukan. Silakan mulai ulang.']);
        }

        return view('pages.auth.reset-password', ['email' => $email]);
    }

    /**
     * Langkah 3: simpan password baru.
     */
    public function resetPassword(Request $request)
    {
        $email = $request->session()->get('forgot_email');
        $token = $request->session()->get('forgot_token');

        if (! $email || ! $token) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset password tidak ditemukan. Silakan mulai ulang.']);
        }

        $request->validate([
            'password' => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
        ], [
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
        ]);

        $otp = Otp::where('email', $email)->first();
        $savedToken = $otp->user_data['reset_token'] ?? null;

        if (! $otp || ! $savedToken || ! hash_equals($savedToken, $token)) {
            throw ValidationException::withMessages(['password' => 'Sesi reset password tidak valid. Silakan mulai ulang.']);
        }

        if (Carbon::now()->isAfter($otp->expires_at)) {
            throw ValidationException::withMessages(['password' => 'Sesi reset password telah kedaluwarsa. Silakan mulai ulang.']);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages(['password' => 'Pengguna tidak ditemukan.']);
        }

        // Password baru wajib berbeda dengan password lama.
        if (Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password baru tidak boleh sama dengan password lama.',
            ]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        // Cabut token API lama & hapus OTP setelah berhasil.
        $user->tokens()->delete();
        $otp->delete();

        ActivityLogger::log('user.password_reset', 'Mereset password lewat lupa password', user: $user);

        $request->session()->forget(['forgot_email', 'forgot_token', 'forgot_verified_at']);

        return redirect()->route('login')->with('success', 'Password berhasil direset. Silakan login dengan password baru Anda.');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            ActivityLogger::log('user.logout', 'Logout dari web panel', user: $user);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle callback dari Google
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->id)
                ->orWhere('email', $googleUser->email)
                ->first();

            if (!$user) {
                return redirect()->route('login')->withErrors([
                'email' => 'Akun dengan email ini belum terdaftar. Hubungi Admin untuk menambahkan Akun Email',
                ]);
            }

            if ($user->role === 'kasir') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akses ditolak. Kasir tidak dapat login ke Web Admin.'
                ]);
            }

            if (!$user->google_id) {
                $user->update(['google_id' => $googleUser->id]);
            }

            // Jika 2FA aktif, tahan login sampai kode diverifikasi.
            if ($user->two_factor_confirmed_at !== null) {
                request()->session()->put([
                    '2fa:user:id' => $user->id,
                    '2fa:remember' => true,
                ]);

                return redirect()->route('two-factor.challenge');
            }

            // Login user dan buat session
            Auth::login($user, true);
            request()->session()->regenerate();

            ActivityLogger::log('user.login', 'Login ke web panel lewat Google', user: $user);

            if (empty($user->phone)) {
                return redirect()->route('profile')->with('warning', 'Silakan lengkapi nomor telepon Anda.');
            }

            return redirect()->intended(route('dashboard'));

        } catch (\Exception $e) {
            // Log error untuk debug di storage/logs/laravel.log
            Log::error('Google Auth Error: ' . $e->getMessage());

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal login Google: ' . $e->getMessage(),
            ]);
        }
    }
}

