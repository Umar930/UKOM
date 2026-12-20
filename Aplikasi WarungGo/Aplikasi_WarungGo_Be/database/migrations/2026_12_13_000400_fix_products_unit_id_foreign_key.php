<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan foreign key products.unit_id.
 *
 * Migration 2026_11_15_145310_add_units_produk sempat membuat constraint
 * `products_unit_id_foreign` yang merujuk ke tabel `products` (bukan `units`),
 * sehingga setiap simpan produk gagal dengan error:
 *
 *   SQLSTATE[23000]: Cannot add or update a child row: a foreign key
 *   constraint fails (`products_unit_id_foreign` ... REFERENCES `products`)
 *
 * Migration ini mengganti constraint tersebut agar benar-benar merujuk ke
 * tabel `units`. Pada driver yang tidak mendukung ALTER foreign key (sqlite)
 * migration ini tidak melakukan apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $current = DB::selectOne(
            "SELECT REFERENCED_TABLE_NAME AS ref_table
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'products'
               AND COLUMN_NAME = 'unit_id'
               AND REFERENCED_TABLE_NAME IS NOT NULL"
        );

        // Sudah benar -> tidak perlu diubah.
        if ($current && $current->ref_table === 'units') {
            return;
        }

        // Buang nilai unit_id yang tidak ada di tabel units agar FK baru valid.
        if (Schema::hasTable('units')) {
            DB::table('products')
                ->whereNotNull('unit_id')
                ->whereNotIn('unit_id', DB::table('units')->select('id'))
                ->update(['unit_id' => null]);
        }

        if ($current) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['unit_id']);
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Tidak di-rollback: constraint lama memang salah.
    }
};
