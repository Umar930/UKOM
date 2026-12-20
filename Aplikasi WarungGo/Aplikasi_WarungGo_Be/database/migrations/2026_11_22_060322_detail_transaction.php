<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabel ini sudah dibuat pada migration 2026_02_10_000000_create_warunggo_tables
        // (lalu ditambah kolom product_name pada 2026_03_25_140100). Guard ini
        // mencegah error "table already exists" saat migrate fresh / testing.
        if (Schema::hasTable('transaction_details')) {
            return;
        }

        Schema::create('transaction_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('set null');
            $table->string('product_name')->nullable()->constrained('products')->onDelete('set null');
            $table->decimal('qty', 10, 3);
            $table->decimal('price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
