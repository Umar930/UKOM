<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data lama: kasir/co-owner yang dibuat sebelum sistem multi-toko belum punya
 * owner_id, sehingga warungnya tidak bisa di-resolve. Kalau database hanya
 * memiliki satu warung, seluruh staff otomatis dihubungkan ke owner warung itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('stores')->count() !== 1) {
            return;
        }

        $rootOwnerId = DB::table('stores')->value('user_id');

        if (! $rootOwnerId) {
            return;
        }

        DB::table('users')
            ->whereIn('role', ['owner', 'kasir'])
            ->where('id', '!=', $rootOwnerId)
            ->whereNull('owner_id')
            ->update(['owner_id' => $rootOwnerId]);
    }

    public function down(): void
    {
        // Tidak ada rollback: data owner_id lama tidak bisa dikembalikan.
    }
};
