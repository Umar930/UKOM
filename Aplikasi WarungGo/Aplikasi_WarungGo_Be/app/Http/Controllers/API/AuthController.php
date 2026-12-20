<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\Store;
use App\Models\Otp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use App\Mail\SendOtpMail;
use App\Services\RecaptchaService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AuthController extends BaseController
{
    /**
     * Verifikasi captcha Google reCAPTCHA dari aplikasi mobile.
     *
     * Mengembalikan JsonResponse (422) jika captcha tidak ada / tidak valid,
     * atau null jika captcha lolos verifikasi.
     */
    private function captchaError(Request $request): ?JsonResponse
    {
        $token = $request->input('captcha_token');

        if (blank($token)) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
                'errors'  => ['captcha_token' => ['Captcha wajib diverifikasi.']],
            ], 422);
        }

        if (! RecaptchaService::verify(is_string($token) ? $token : null, $request->ip())) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.',
                'errors'  => ['captcha_token' => ['Verifikasi captcha tidak valid atau sudah kedaluwarsa.']],
            ], 422);
        }

        return null;
    }

    /**
     * Register a new owner
     * 
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {

        if (User::where('email', $request->email)->exists()) {
            return response()->json(['success' => false, 'message' => 'Email sudah terdaftar'], 400);
        }

        // Generate Kode OTP 6 Digit
        $otpCode = rand(100000, 999999);

        Otp::updateOrCreate(
            ['email' => $request->email],
            [
                'otp_code' => $otpCode,
                'user_data' => [
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    // Register aplikasi Android hanya untuk owner warung.
                    'role' => User::ROLE_OWNER,
                    'phone' => $request->phone,
                    'store_name' => $request->store_name,
                    'address' => $request->store_address ?? $request->address,
                    'store_phone' => $request->store_phone ?? $request->phone,
                    'store_category' => $request->store_category,
                    'operational_hours' => $request->operational_hours,
                    ],
                'expires_at' => Carbon::now()->addMinutes(5),
            ]
        );

        // Kirim Email OTP
        try {
            Mail::to($request->email)->send(new SendOtpMail($otpCode, 'register'));
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengirim email OTP: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP berhasil dikirim ke email Anda',
            'data' => [
                'email' => $request->email
            ]
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $cleanEmail = trim(strtolower($request->email));
        $cleanOtp = trim($request->otp_code);

        $request->merge([
            'email' => $cleanEmail,
            'otp_code' => $cleanOtp,
        ]);

        $request->validate([
            'email' => 'required|email',
            'otp_code' => 'required|string|size:6',
        ]);

        $otpData = Otp::where('email', $cleanEmail)
            ->where(DB::raw('CAST(otp_code AS CHAR)'), $cleanOtp)
            ->first();

        if (!$otpData) {
            return response()->json(['success' => false, 'message' => 'Kode OTP salah'], 400);
        }

        if (($otpData->user_data['type'] ?? 'register') !== 'register') {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak valid untuk registrasi'], 400);
        }

        if (Carbon::now()->isAfter($otpData->expires_at)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP sudah kedaluwarsa'], 400);
        }

        $userData = $otpData->user_data;

        if (!$userData) {
            return response()->json(['success' => false, 'message' => 'Data registrasi tidak ditemukan'], 400);
        }

        try {
            $result = DB::transaction(function () use ($userData, $otpData) {
                $user = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => $userData['password'],
                    'role' => $userData['role'],
                    'phone' => $userData['phone'],
                    'email_verified_at' => Carbon::now(),
                ]);

                // Owner pertama langsung memiliki warung dari data yang diisi
                // pada langkah "Informasi Warung" saat register.
                if (!empty($userData['store_name'])) {
                    Store::create([
                        'user_id' => $user->id,
                        'store_name' => $userData['store_name'],
                        'address' => $userData['address'] ?? null,
                        'phone' => $userData['store_phone'] ?? ($userData['phone'] ?? null),
                        'category' => $userData['store_category'] ?? null,
                        'operational_hours' => $userData['operational_hours'] ?? null,
                    ]);
                }

                // Hapus OTP setelah berhasil dipasang
                $otpData->delete();

                // Beritahu admin setelah user resmi aktif
                try {
                    $admins = User::where('role', 'admin')->get();
                    foreach ($admins as $admin) {
                        Notification::createUserAlertNotification($admin, $user, 'added');
                    }
                } catch (\Exception $e) {
                    // Jangan batalkan registrasi hanya karena notifikasi admin gagal
                }

                // Terbitkan Token Login
                $token = $user->createToken('auth_token')->plainTextToken;

                return [
                    'user' => $user->load('store'),
                    'token' => $token,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Verifikasi berhasil',
                'data' => [
                    'user' => $result['user'],
                    'token' => $result['token'],
                    'token_type' => 'Bearer',
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pendaftaran: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Login user
     * 
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->unauthorizedResponse('Email atau password salah');
        }

        $user = User::where('email', $request->email)->first();

        // Restrict admin from logging into mobile app
        if ($user && $user->role === 'admin') {
            Auth::logout();
            return $this->forbiddenResponse('Akses ditolak. Admin tidak dapat login ke Aplikasi Mobile.');
        }

        $user = User::with('store')->find(Auth::id());
        $token = $user->createToken('auth_token')->plainTextToken;

        ActivityLogger::log('user.login', 'Login dari aplikasi Android', user: $user, app: 'android');

        $storeId = $user->resolveStoreId();
        $store = $storeId ? Store::find($storeId) : null;

        return $this->successResponse([
            'user' => $user->load('store'),
            'role' => $user->role,
            'store_id' => $store?->id,
            'store' => $store,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil');
    }

    /**
     * Logout user
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        ActivityLogger::log('user.logout', 'Logout dari aplikasi Android', user: $request->user(), app: 'android');

        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logout berhasil');
    }

    /**
     * Get current user profile
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        // Owner pertama, co-owner, dan kasir semuanya memakai warung yang sama.
        $storeId = $user->resolveStoreId();
        $store = $storeId ? Store::find($storeId) : null;

        $userData = $user->toArray();
        $userData['store_info'] = $store;
        $userData['store_id'] = $storeId;

        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully',
            'data'    => $userData
        ]);
    }

    /**
     * Update profile
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'min:15'],
        ]);

        $user = $request->user();

        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->has('phone')) {
            $user->phone = $request->phone;
        }

        $user->save();

        return $this->successResponse([
            'user' => $user->load('store'),
        ], 'Profil berhasil diperbarui');
    }

    /**
     * Upload profile photo
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateProfilePhoto(Request $request): JsonResponse
    {
        // Batas dinaikkan ke 5 MB: foto dari kamera ponsel sering > 2 MB.
        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'profile_photo.required' => 'Pilih foto profil terlebih dahulu',
            'profile_photo.image' => 'File harus berupa gambar',
            'profile_photo.mimes' => 'Format gambar harus JPG, PNG, atau WEBP',
            'profile_photo.max' => 'Ukuran gambar maksimal 5 MB',
            'profile_photo.uploaded' => 'Gagal mengunggah gambar. Ukuran file mungkin melebihi batas server.',
        ]);

        $user = $request->user();

        if ($user->profile_photo && Storage::disk("public")->exists($user->profile_photo)) {

            Storage::disk('public')->delete($user->profile_photo);
        }

        $path = $request->file('profile_photo')->store('profile-photos', 'public');

        $user->profile_photo = $path;
        $user->save();

        $user->profile_photo_url = asset('storage/' . $path);

        return $this->successResponse([
            'user' => $user->load('store'),
        ], 'Foto profil berhasil diperbarui');
    }

    public function getProfile(Request $request)
    {
        // Load relasi store
        $user = $request->user()->load('store');

        return $this->successResponse([
            'user' => $user
        ]);
    }

    public function updatePassword(Request $request)
    {
        // Validasi input (aturan sama dengan aplikasi Android)
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password'         => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
                'different:current_password',
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi',
            'password.required'         => 'Password baru wajib diisi',
            'password.min'              => 'Password minimal 8 karakter',
            'password.mixed'            => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers'          => 'Password harus mengandung angka',
            'password.confirmed'        => 'Konfirmasi password tidak cocok',
            'password.different'        => 'Password baru tidak boleh sama dengan password lama',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        // Cek password saat ini
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini salah!'
            ], 400);
        }

        // Cek apakah password baru sama dengan password lama (menolak reuse)
        if (Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password baru tidak boleh sama dengan password lama!',
                'errors'  => [
                    'password' => ['Password baru tidak boleh sama dengan password lama!'],
                ],
            ], 422);
        }

        // Update password baru
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diupdate!'
        ], 200);
    }

    public function sendForgotPasswordOtp(Request $request): JsonResponse
    {
        // Verifikasi captcha Google reCAPTCHA sebelum mengirim OTP
        if ($captchaError = $this->captchaError($request)) {
            return $captchaError;
        }

        $cleanEmail = trim(strtolower($request->email));
        $request->merge(['email' => $cleanEmail]);

        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $cleanEmail)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar dalam sistem.'
            ], 404);
        }

        $otpCode = rand(100000, 999999);

        Otp::updateOrCreate(
            ['email' => $cleanEmail],
            [
                'otp_code'   => $otpCode,
                'user_data'  => ['type' => 'forgot_password', 'user_id' => $user->id],
                'expires_at' => Carbon::now()->addMinutes(5),
            ]
        );

        try {
            Mail::to($cleanEmail)->send(new SendOtpMail($otpCode, 'forgot_password'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email OTP: ' . $e->getMessage()
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP reset password telah dikirim ke email Anda.',
            'data'    => ['email' => $cleanEmail]
        ]);
    }

    public function verifyForgotPasswordOtp(Request $request): JsonResponse
    {
        $cleanEmail = trim(strtolower($request->email));
        $cleanOtp = trim($request->otp_code);

        $request->merge(['email' => $cleanEmail, 'otp_code' => $cleanOtp]);

        $request->validate([
            'email'    => 'required|email',
            'otp_code' => 'required|string|size:6',
        ]);

        $otpData = Otp::where('email', $cleanEmail)
            ->where(DB::raw('CAST(otp_code AS CHAR)'), $cleanOtp)
            ->first();

        if (!$otpData) {
            return response()->json(['success' => false, 'message' => 'Kode OTP salah'], 400);
        }

        if (($otpData->user_data['type'] ?? '') !== 'forgot_password') {
            return response()->json(['success' => false, 'message' => 'Kode OTP tidak valid untuk reset password'], 400);
        }

        if (Carbon::now()->isAfter($otpData->expires_at)) {
            return response()->json(['success' => false, 'message' => 'Kode OTP sudah kedaluwarsa'], 400);
        }

        // Terbitkan reset_token sementara (sekali pakai) untuk tahap ubah password
        $resetToken = Str::random(60);
        $otpData->update([
            'user_data'  => ['type' => 'forgot_password', 'reset_token' => $resetToken],
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP valid, silakan buat password baru.',
            'data'    => [
                'email'       => $cleanEmail,
                'reset_token' => $resetToken,
            ]
        ]);
    }

    public function resetPasswordWithOtp(Request $request): JsonResponse
    {
        $cleanEmail = trim(strtolower($request->email));
        $request->merge(['email' => $cleanEmail]);

        $validator = Validator::make($request->all(), [
            'email'       => 'required|email',
            'reset_token' => 'required|string',
            'password'    => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
        ], [
            'email.required'      => 'Email wajib diisi',
            'email.email'         => 'Format email tidak valid',
            'reset_token.required' => 'Sesi reset password tidak valid',
            'password.required'   => 'Password baru wajib diisi',
            'password.min'        => 'Password minimal 8 karakter',
            'password.mixed'      => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers'    => 'Password harus mengandung angka',
            'password.confirmed'  => 'Konfirmasi password tidak cocok',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $otpData = Otp::where('email', $cleanEmail)->first();
        $savedToken = $otpData->user_data['reset_token'] ?? null;

        if (!$otpData || !$savedToken || !hash_equals($savedToken, $request->reset_token)) {
            return response()->json(['success' => false, 'message' => 'Sesi reset password tidak valid'], 400);
        }

        if (Carbon::now()->isAfter($otpData->expires_at)) {
            return response()->json(['success' => false, 'message' => 'Sesi reset password telah kedaluwarsa'], 400);
        }

        $user = User::where('email', $cleanEmail)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan'], 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Cabut semua token Sanctum lama & hapus OTP
        $user->tokens()->delete();
        $otpData->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil direset. Silakan login kembali.'
        ]);
    }

    public function googleLoginApi(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        try {
            $googleUser = Socialite::driver('google')->userFromToken($request->id_token);

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Google ini belum terdaftar. Silakan daftar secara manual terlebih dahulu atau hubungi admin.'
                ], 404);
            }

            $avatarUrl = $googleUser->getAvatar();

            // Update user info if needed
            $updateData = [];
            if (!$user->google_id) {
                $updateData['google_id'] = $googleUser->getId();
            }
            if (empty($user->profile_photo) && $avatarUrl) {
                $updateData['profile_photo'] = $avatarUrl;
            }
            if (!empty($updateData)) {
                $user->update($updateData);
            }

            $user->load('store');

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login Google Berhasil',
                'data' => [
                    'token' => $token,
                    'user'  => $user
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid: ' . $e->getMessage()
            ], 401);
        }
    }
}
