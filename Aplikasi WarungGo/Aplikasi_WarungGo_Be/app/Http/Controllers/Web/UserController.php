<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /**
     * Show users page
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->with('owner')->orderBy('name')->paginate(15)->withQueryString();

        // Stats
        $stats = [
            'total' => User::count(),
            'owners' => User::where('role', 'owner')->count(),
            'admins' => User::where('role', 'admin')->count(),
            'kasirs' => User::where('role', 'kasir')->count(),
        ];

        // Admin bisa menempatkan staff pada warung tertentu saat membuat user.
        $stores = Store::orderBy('store_name')->get();

        return view('pages.users', compact('users', 'stats', 'stores'));
    }

    /**
     * Store new user
     */
    public function store(Request $request)
    {
        \Log::info('UserController@store called', [
            'user' => auth()->user()?->email,
            'request_data' => $request->except(['password', 'password_confirmation']),
        ]);
        
        // Use Validator to handle redirect explicitly to users page
        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
            'role' => ['required', Rule::in(['owner', 'admin', 'kasir'])],
            'phone' => 'nullable|string|max:20',
            'store_id' => ['nullable', 'exists:stores,id'],
        ], [
            'store_id.exists' => 'Warung yang dipilih tidak ditemukan',
            'name.required' => 'Nama wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'role.required' => 'Role wajib dipilih',
        ]);

        if ($validator->fails()) {
            \Log::info('Validation failed', ['errors' => $validator->errors()->all()]);
            return redirect()->route('users')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        \Log::info('Validation passed', ['validated' => array_keys($validated)]);

        try {
            // Staff (owner/kasir) yang ditempatkan pada warung tertentu
            // otomatis mengikuti owner pertama warung tersebut.
            $storeId = $validated['store_id'] ?? null;
            unset($validated['store_id']);

            if ($validated['role'] !== 'admin' && $storeId) {
                $ownerId = Store::whereKey($storeId)->value('user_id');

                if ($ownerId) {
                    $validated['owner_id'] = (int) $ownerId;
                }
            }

            // Password will be auto-hashed by User model cast
            $user = User::create($validated);

            \Log::info('User created', ['user_id' => $user->id, 'name' => $user->name]);
            
            if (!$user) {
                return redirect()->route('users')->with('error', 'Gagal membuat user. Silakan coba lagi.');
            }

            ActivityLogger::log(
                'user.created',
                'Menambahkan user baru: ' . $user->name . ' (' . ucfirst($user->role) . ')',
                subject: $user
            );

            // Create Notification (hanya untuk pengelola warung terkait)
            if ($validated['role'] === 'admin') {
                $recipients = User::whereIn('role', ['admin'])->get();
            } else {
                $recipientIds = $user->owner_id
                    ? User::idsForStore($user->resolveStoreId())
                    : [];

                $recipients = empty($recipientIds)
                    ? User::whereIn('role', ['admin'])->get()
                    : User::whereIn('id', $recipientIds)->get();
            }

            foreach ($recipients as $owner) {
                if ($owner->id !== $user->id) {
                    \App\Models\Notification::createUserAlertNotification($owner, $user, 'added');
                }
            }

            return redirect()->route('users')->with('success', 'User "' . $user->name . '" berhasil ditambahkan!');
        } catch (\Exception $e) {
            \Log::error('User creation error', ['error' => $e->getMessage()]);
            return redirect()->route('users')->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => [
                'nullable',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
            ],
            'role' => ['required', Rule::in(['owner', 'admin', 'kasir'])],
            'phone' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.min' => 'Password minimal 8 karakter',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'role.required' => 'Role wajib dipilih',
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            // Store plain password for demo credentials
            $validated['demo_password'] = $validated['password'];
        }
        // Password will be auto-hashed by User model cast

        $user->update($validated);

        ActivityLogger::log(
            'user.updated',
            'Memperbarui data user: ' . $user->name . ' (' . ucfirst($user->role) . ')',
            subject: $user
        );

        return redirect()->route('users')->with('success', 'User berhasil diupdate!');
    }

    /**
     * Delete user
     */
    public function destroy(User $user)
    {
        // Prevent deleting own account
        if ($user->id === auth()->id()) {
            return redirect()->route('users')->with('error', 'Tidak bisa menghapus akun sendiri!');
        }

        // Prevent deleting last admin
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return redirect()->route('users')->with('error', 'Tidak bisa menghapus admin terakhir!');
        }

        $deletedUser = clone $user;
        $user->delete();

        ActivityLogger::log(
            'user.deleted',
            'Menghapus user: ' . $deletedUser->name . ' (' . ucfirst($deletedUser->role) . ')',
            subject: $deletedUser
        );

        // Create Notification
        $owners = User::whereIn('role', ['owner', 'admin'])->get();
        foreach ($owners as $owner) {
            if ($owner->id !== $deletedUser->id) {
                \App\Models\Notification::createUserAlertNotification($owner, $deletedUser, 'deleted');
            }
        }

        return redirect()->route('users')->with('success', 'User berhasil dihapus!');
    }
}
