<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rapikan data transaksi lama.
 *
 * Sebelum perbaikan, transaksi tunai/piutang hasil POS disimpan tanpa
 * payment_method, payment_status, dan transaction_status (null / pending),
 * sehingga laporan dan riwayat menampilkan status yang salah.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Lengkapi kolom payment_method (nama metode) dari relasi.
        $methods = DB::table('payment_methods')->select('id', 'method_name')->get();

        foreach ($methods as $method) {
            DB::table('transactions')
                ->where('payment_method_id', $method->id)
                ->where(function ($query) {
                    $query->whereNull('payment_method')->orWhere('payment_method', '');
                })
                ->update(['payment_method' => $method->method_name]);
        }

        // 2. Tentukan metode mana yang piutang / kasbon.
        $receivableIds = DB::table('payment_methods')
            ->where(function ($query) {
                $query->whereIn('code', ['receivable', 'credit', 'piutang', 'kasbon', 'hutang'])
                    ->orWhere('method_name', 'like', '%piutang%')
                    ->orWhere('method_name', 'like', '%kasbon%')
                    ->orWhere('method_name', 'like', '%hutang%');
            })
            ->pluck('id')
            ->all();

        // 3. Piutang lama: tetap pending.
        DB::table('transactions')
            ->whereIn('payment_method_id', $receivableIds)
            ->where(function ($query) {
                $query->whereNull('payment_status')
                    ->orWhere('payment_status', '')
                    ->orWhere('payment_status', 'pending');
            })
            ->update([
                'payment_status' => 'pending',
                'transaction_status' => 'pending',
            ]);

        // 4. Transaksi non-piutang yang sudah dibayar tunai tapi statusnya belum
        //    benar. Transaksi Midtrans (punya order id / token) dilewati karena
        //    statusnya ditentukan webhook.
        DB::table('transactions')
            ->where(function ($query) use ($receivableIds) {
                $query->whereNull('payment_method_id')
                    ->orWhereNotIn('payment_method_id', $receivableIds);
            })
            ->whereNull('midtrans_order_id')
            ->where(function ($query) {
                $query->whereNull('payment_status')
                    ->orWhere('payment_status', '')
                    ->orWhere('payment_status', 'pending');
            })
            ->update([
                'payment_status' => 'paid',
                'transaction_status' => 'completed',
                'paid_amount' => DB::raw('total_price'),
                'change_amount' => 0,
            ]);

        // 5. paid_at untuk transaksi yang sudah lunas tapi belum punya waktu bayar.
        DB::table('transactions')
            ->where('payment_status', 'paid')
            ->whereNull('paid_at')
            ->update(['paid_at' => DB::raw('transaction_date')]);
    }

    public function down(): void
    {
        // Tidak ada rollback: status data lama tidak dapat dikembalikan.
    }
};
