<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom `amount` berubah menjadi jumlah barang yang dibeli (string,
     * opsional, mis. "2 dus", "5 kg"), sedangkan `total_price` menyimpan
     * total harga pengeluaran (wajib diisi).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('expenses', 'total_price')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->decimal('total_price', 15, 2)->nullable()->after('amount');
            });
        }

        // Pindahkan nominal lama ke total_price sebelum tipe amount diubah.
        DB::table('expenses')->update([
            'total_price' => DB::raw('amount'),
        ]);

        // Amankan baris lama yang nominalnya kosong agar kolom wajib ini valid.
        DB::table('expenses')->whereNull('total_price')->update(['total_price' => 0]);

        Schema::table('expenses', function (Blueprint $table) {
            $table->string('amount')->nullable()->change();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('total_price', 15, 2)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Kembalikan amount ke numerik; nilai non-numerik diselamatkan dulu.
        DB::table('expenses')->get()->each(function ($expense) {
            if ($expense->amount !== null && ! is_numeric($expense->amount)) {
                DB::table('expenses')->where('id', $expense->id)->update(['amount' => null]);
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('amount', 15, 2)->nullable()->change();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('total_price');
        });
    }
};
