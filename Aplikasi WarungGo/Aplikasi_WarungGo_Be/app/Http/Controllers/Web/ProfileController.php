<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\TwoFactorService;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Show profile page
     */
    public function index(TwoFactorService $twoFactor)
    {
        $user = Auth::user();
        $store = null;

        // Setup 2FA yang belum dikonfirmasi: tampilkan QR Code + secret manual.
        $twoFactorSecret = null;
        $twoFactorQrSvg = null;

        if ($user->two_factor_secret && ! $user->two_factor_confirmed_at) {
            $twoFactorSecret = $user->two_factor_secret;
            $twoFactorQrSvg = $twoFactor->qrCodeSvg($user, $twoFactorSecret);
        }

        if (in_array($user->role, ['owner'])) {
            $storeId = StoreContext::id();

            if ($storeId) {
                // Co-owner pun melihat warung yang sama dengan owner pertama.
                $store = Store::find($storeId);
            } else {
                // Owner pertama tanpa warung: buat data toko kosong.
                $store = Store::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'store_name' => 'Toko ' . $user->name,
                        'address' => null,
                        'phone' => $user->phone,
                        'category' => 'Toko Kelontong & Sembako',
                        'operational_hours' => '08.00 - 20.00',
                    ]
                );
            }
        }

        return view('pages.profile', compact('user', 'store', 'twoFactorSecret', 'twoFactorQrSvg'));
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $user->update($validated);

        return redirect()->route('profile')->with('success', 'Profil berhasil diupdate!');
    }

    /**
     * Update profile photo
     */
    public function updatePhoto(Request $request)
    {
        // Batas dinaikkan ke 5 MB: foto dari kamera ponsel sering > 2 MB.
        $request->validate([
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], [
            'profile_photo.required' => 'Pilih foto profil terlebih dahulu',
            'profile_photo.image' => 'File harus berupa gambar',
            'profile_photo.mimes' => 'Format gambar harus JPG, PNG, GIF, atau WEBP',
            'profile_photo.max' => 'Ukuran gambar maksimal 5 MB',
            'profile_photo.uploaded' => 'Gagal mengunggah gambar. Ukuran file mungkin melebihi batas server.',
        ]);

        $user = Auth::user();

        // Delete old photo if exists
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        // Store new photo
        $path = $request->file('profile_photo')->store('profile-photos', 'public');

        $user->update(['profile_photo' => $path]);

        return redirect()->route('profile')->with('success', 'Foto profil berhasil diupdate!');
    }

    /**
     * Delete profile photo
     */
    public function deletePhoto()
    {
        $user = Auth::user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->update(['profile_photo' => null]);
        }

        return redirect()->route('profile')->with('success', 'Foto profil berhasil dihapus!');
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
                'different:current_password',
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi',
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'password.different' => 'Password baru tidak boleh sama dengan password lama',
        ]);

        if ($validator->fails()) {
            return redirect()->route('profile')
                ->withErrors($validator)
                ->withInput();
        }

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('profile')
                ->with('error', 'Password saat ini salah!')
                ->withErrors(['current_password' => 'Password saat ini salah!']);
        }

        // Cek apakah password baru sama dengan password lama
        if (Hash::check($request->password, $user->password)) {
            return redirect()->route('profile')
                ->with('error', 'Password baru tidak boleh sama dengan password lama!')
                ->withErrors(['password' => 'Password baru tidak boleh sama dengan password lama!']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('profile')->with('success', 'Password berhasil diupdate!');
    }

    /**
     * Update store settings from profile
     */
    public function updateStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'category' => 'nullable|string|max:100',
            'operational_hours' => 'nullable|string|max:150',
        ]);

        $storeId = StoreContext::id();

        if ($storeId) {
            // Owner & co-owner mengubah warung yang sama.
            Store::whereKey($storeId)->update($validated);
        } else {
            Store::updateOrCreate(['user_id' => $user->id], $validated);
        }

        return redirect()->route('profile')->with('success', 'Informasi toko berhasil diupdate!');
    }
}

