<?php

namespace App\Support;

use App\Models\Store;
use App\Models\User;

/**
 * Konteks toko/warung untuk request yang sedang berjalan.
 *
 * Semua data operasional (produk, transaksi, pengeluaran, notifikasi, dst)
 * difilter berdasarkan store_id yang di-resolve dari user yang login:
 * - owner pertama (yang register) memiliki baris di tabel stores;
 * - co-owner & kasir yang ditambahkan owner mengikuti owner_id sampai
 *   menemukan toko milik owner pertama tersebut;
 * - admin web tidak memiliki toko sehingga melihat semua data.
 *
 * Nilai ini diisi oleh middleware ResolveStoreContext di awal request dan
 * dipakai oleh trait BelongsToStore (global scope + auto-fill saat insert).
 */
class StoreContext
{
    private static ?int $storeId = null;

    /** Cache resolusi per user id agar tidak query berulang dalam 1 request. */
    private static array $resolved = [];

    public static function reset(): void
    {
        self::$storeId = null;
        self::$resolved = [];
    }

    public static function set(?int $storeId): void
    {
        self::$storeId = $storeId;
    }

    public static function id(): ?int
    {
        return self::$storeId;
    }

    public static function has(): bool
    {
        return self::$storeId !== null;
    }

    public static function setForUser(?User $user): void
    {
        self::$storeId = self::resolveForUser($user);
    }

    /**
     * Cari store_id milik user dengan menelusuri rantai owner_id.
     */
    public static function resolveForUser(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        // Admin adalah pengelola platform, bukan bagian dari satu warung.
        if (strtolower((string) $user->role) === User::ROLE_ADMIN) {
            return null;
        }

        if (array_key_exists($user->id, self::$resolved)) {
            return self::$resolved[$user->id];
        }

        $current = $user;
        $visited = [];
        $storeId = null;

        while ($current && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;

            $found = Store::where('user_id', $current->id)->value('id');

            if ($found) {
                $storeId = (int) $found;
                break;
            }

            $current = $current->owner_id ? User::find($current->owner_id) : null;
        }

        return self::$resolved[$user->id] = $storeId;
    }

    /**
     * Owner pertama (pemilik baris stores) dari sebuah toko.
     */
    public static function rootOwnerId(?int $storeId = null): ?int
    {
        $storeId = $storeId ?? self::$storeId;

        if (! $storeId) {
            return null;
        }

        $ownerId = Store::whereKey($storeId)->value('user_id');

        return $ownerId ? (int) $ownerId : null;
    }

    public static function forgetCache(): void
    {
        self::$resolved = [];
    }
}
