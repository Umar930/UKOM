<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Notification;
use App\Models\User;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Manajemen staff (owner / kasir) untuk satu warung.
 *
 * Hanya owner (termasuk co-owner) yang bisa mengakses resource ini, dan semua
 * data dibatasi pada staff warung miliknya (ditentukan lewat store_id dari
 * rantai owner_id).
 */
class UserController extends BaseController
{
    /**
     * Daftar staff pada warung user yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $storeId = StoreContext::id();

        if (! $storeId) {
            return $this->forbiddenResponse('Akun Anda belum memiliki warung. Lengkapi informasi warung terlebih dahulu.');
        }

        $perPage = (int) $request->input('per_page', 15);

        $query = User::forStore($storeId)
            ->whereIn('role', [User::ROLE_OWNER, User::ROLE_KASIR]);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($users);
    }

    /**
     * Tambah staff baru (co-owner atau kasir) ke warung user yang login.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $currentUser = $request->user();
        $storeId = StoreContext::id();

        if (! $storeId) {
            return $this->forbiddenResponse('Akun Anda belum memiliki warung. Lengkapi informasi warung terlebih dahulu.');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => $request->phone,
            // Staff baru langsung terhubung ke owner yang menambahkannya.
            'owner_id' => $currentUser->id,
        ]);

        // Notifikasi untuk sesama pengelola warung yang sama.
        $recipientIds = array_diff(
            User::idsForStore($storeId),
            [$currentUser->id, $user->id]
        );

        if (! empty($recipientIds)) {
            foreach (User::whereIn('id', $recipientIds)->get() as $notifiedUser) {
                Notification::createUserAlertNotification($notifiedUser, $user, 'added');
            }
        }

        return $this->createdResponse($user, 'Staff berhasil ditambahkan');
    }

    /**
     * Detail staff.
     */
    public function show(User $user): JsonResponse
    {
        if ($denied = $this->ensureStaffOfSameStore($user)) {
            return $denied;
        }

        return $this->successResponse($user);
    }

    /**
     * Update data staff.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        if ($denied = $this->ensureStaffOfSameStore($user)) {
            return $denied;
        }

        if ($user->isRootOwner()) {
            return $this->forbiddenResponse('Data owner utama tidak dapat diubah dari menu kelola staff');
        }

        $data = $request->only(['name', 'email', 'role', 'phone']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return $this->successResponse($user, 'Staff berhasil diperbarui');
    }

    /**
     * Hapus staff.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->ensureStaffOfSameStore($user)) {
            return $denied;
        }

        if ($user->id === $request->user()->id) {
            return $this->forbiddenResponse('Tidak dapat menghapus akun sendiri');
        }

        if ($user->isRootOwner()) {
            return $this->forbiddenResponse('Owner utama tidak dapat dihapus');
        }

        $deletedUser = clone $user;

        $user->tokens()->delete();
        $user->delete();

        $recipientIds = array_diff(
            User::idsForStore(StoreContext::id()),
            [$request->user()->id, $deletedUser->id]
        );

        if (! empty($recipientIds)) {
            foreach (User::whereIn('id', $recipientIds)->get() as $notifiedUser) {
                Notification::createUserAlertNotification($notifiedUser, $deletedUser, 'deleted');
            }
        }

        return $this->successResponse(null, 'Staff berhasil dihapus');
    }

    /**
     * Staff harus berada pada warung yang sama dan bukan admin platform.
     */
    private function ensureStaffOfSameStore(User $user): ?JsonResponse
    {
        if (in_array($user->role, [User::ROLE_ADMIN], true)) {
            return $this->notFoundResponse('Data tidak ditemukan pada warung Anda');
        }

        if (! in_array($user->id, User::idsForStore(StoreContext::id()), true)) {
            return $this->notFoundResponse('Data tidak ditemukan pada warung Anda');
        }

        return null;
    }
}
