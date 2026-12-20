<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan metode pembayaran "Piutang / Kasbon" beserta kode yang dipakai
 * aplikasi Android (code = receivable).
 *
 * Sebelumnya metode ini belum ada di database sehingga aplikasi mem-fallback
 * ke id 4 (BCA Virtual Account) ketika mencatat transaksi piutang.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('payment_methods')->where('code', 'receivable')->exists();

        if (! $exists) {
            DB::table('payment_methods')->insert([
                'method_name' => 'Piutang / Kasbon',
                'code' => 'receivable',
                'icon_url' => null,
            ]);
        }

        // Pastikan metode tunai selalu punya code 'cash' agar status transaksi
        // tunai bisa dikenali dengan pasti.
        DB::table('payment_methods')
            ->where(function ($query) {
                $query->where('method_name', 'Cash')
                    ->orWhere('method_name', 'Tunai');
            })
            ->where(function ($query) {
                $query->whereNull('code')->orWhere('code', '');
            })
            ->update(['code' => 'cash']);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('code', 'receivable')->delete();
    }
};
