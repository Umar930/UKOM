<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Store\StoreStoreRequest;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Models\Store;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends BaseController
{
    /**
     * Get store detail milik warung user yang login.
     *
     * Owner pertama memakai store miliknya sendiri, sedangkan co-owner & kasir
     * mengikuti rantai owner_id sampai menemukan warung tersebut.
     */
    public function show(Request $request): JsonResponse
    {
        $store = $this->currentStore();

        if (!$store) {
            return response()->json([
                'success' => false,
                'message' => 'Informasi warung tidak ditemukan',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil informasi warung',
            'data' => $store,
        ]);
    }

    /**
     * Create store (hanya owner yang belum punya warung).
     */
    public function store(StoreStoreRequest $request): JsonResponse
    {
        $user = $request->user();

        if (strtolower($user->role ?? '') === 'kasir') {
            return $this->errorResponse('Kasir tidak memiliki akses untuk membuat toko', 403);
        }

        if ($this->currentStore()) {
            return $this->errorResponse('Anda sudah memiliki toko', 400);
        }

        $store = Store::create([
            'user_id' => $user->id,
            'store_name' => $request->store_name,
            'address' => $request->address,
            'phone' => $request->phone,
            'category' => $request->category,
            'operational_hours' => $request->operational_hours,
        ]);

        StoreContext::reset();
        StoreContext::setForUser($user->fresh());

        return $this->createdResponse($store, 'Toko berhasil dibuat');
    }

    /**
     * Update store milik warung user yang login (owner & co-owner).
     */
    public function update(UpdateStoreRequest $request): JsonResponse
    {
        $user = $request->user();

        if (strtolower($user->role ?? '') === 'kasir') {
            return response()->json([
                'success' => false,
                'message' => 'Kasir tidak memiliki izin untuk mengubah informasi warung',
            ], 403);
        }

        if (StoreContext::id() === null) {
            return $this->forbiddenResponse('Akun Anda belum memiliki warung');
        }

        $store = $this->currentStore();

        if (!$store) {
            return $this->notFoundResponse('Toko tidak ditemukan');
        }

        $store->update([
            'store_name' => $request->input('store_name', $store->store_name),
            'address' => $request->input('address', $store->address),
            'phone' => $request->input('phone', $store->phone),
            'category' => $request->input('category', $store->category),
            'operational_hours' => $request->input('operational_hours', $store->operational_hours),
        ]);

        return $this->successResponse($store->fresh(), 'Toko berhasil diperbarui');
    }

    private function currentStore(): ?Store
    {
        $storeId = StoreContext::id();

        return $storeId ? Store::find($storeId) : null;
    }
}
