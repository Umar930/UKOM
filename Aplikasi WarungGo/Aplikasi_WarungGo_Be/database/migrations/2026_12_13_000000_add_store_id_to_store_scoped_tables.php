<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-toko (multi-tenant) data scoping.
 *
 * Menambahkan kolom store_id tepat setelah kolom id pada tabel yang datanya
 * harus mengikuti warung/toko masing-masing, lalu mengisi data lama dengan
 * toko pertama yang ada agar data yang sudah terlanjur dibuat tetap terlihat.
 */
return new class extends Migration
{
    /** Tabel yang wajib memiliki store_id (urutan penting untuk backfill). */
    private array $tables = [
        'products',
        'transactions',
        'transaction_details',
        'expenses',
        'notifications',
        'payments',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'store_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('store_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('stores')
                    ->nullOnDelete();
            });
        }

        // Backfill data lama: seluruh data yang belum punya toko dianggap milik
        // toko pertama (aplikasi sebelumnya hanya melayani satu warung).
        $firstStoreId = DB::table('stores')->min('id');

        if ($firstStoreId) {
            foreach (array_reverse($this->tables) as $tableName) {
                DB::table($tableName)
                    ->whereNull('store_id')
                    ->update(['store_id' => $firstStoreId]);
            }
        }

        // Barcode cukup unik per toko, bukan global: dua warung boleh memakai
        // barcode yang sama. Ganti unique index lama dengan composite unique.
        if (Schema::hasTable('products') && Schema::hasIndex('products', 'products_barcode_unique')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_barcode_unique');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasIndex('products', 'products_store_id_barcode_unique')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unique(['store_id', 'barcode'], 'products_store_id_barcode_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasIndex('products', 'products_store_id_barcode_unique')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_store_id_barcode_unique');
            });
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'store_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('store_id');
            });
        }
    }
};
