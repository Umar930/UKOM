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
        // 1. Alter Transactions Table
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('total_price');
            $table->string('payment_status')->default('pending')->after('payment_method');
            $table->string('transaction_status')->default('pending')->after('payment_status');
            $table->string('payment_token')->nullable()->after('transaction_status');
            $table->string('payment_url')->nullable()->after('payment_token');
            $table->string('midtrans_order_id')->nullable()->after('payment_url');
            $table->timestamp('paid_at')->nullable()->after('midtrans_order_id');
            $table->timestamps(); // adds created_at and updated_at
        });

        // Add product_name to transaction_details to preserve historical data
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_id');
            $table->timestamps();
        });

        // 2. Create Payments Table
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->string('midtrans_order_id')->nullable();
            $table->decimal('gross_amount', 15, 2);
            $table->string('payment_type')->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->string('transaction_status')->nullable();
            $table->string('fraud_status')->nullable();
            $table->timestamp('settlement_time')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'created_at', 'updated_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'transaction_status',
                'payment_token',
                'payment_url',
                'midtrans_order_id',
                'paid_at',
                'created_at',
                'updated_at'
            ]);
        });
    }
};
