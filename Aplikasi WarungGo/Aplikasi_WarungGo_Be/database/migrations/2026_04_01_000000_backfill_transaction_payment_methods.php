<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentMethod;

return new class extends Migration
{
    /**
     * Backfill payment_method_id and payment_method for existing transactions
     * that were created via Midtrans but did not have their payment method resolved.
     */
    public function up(): void
    {
        // Step 1: For transactions that have a payments record (Midtrans),
        // derive and set payment_method_id + payment_method properly.
        $transactions = DB::table('transactions')
            ->join('payments', 'payments.transaction_id', '=', 'transactions.id')
            ->select(
                'transactions.id',
                'transactions.payment_method_id',
                'payments.payment_type',
                'payments.raw_response'
            )
            ->whereNull('transactions.payment_method_id')
            ->get();

        foreach ($transactions as $transaction) {
            $raw = is_string($transaction->raw_response) ? json_decode($transaction->raw_response, true) : ($transaction->raw_response ?? []);
            $paymentType = $transaction->payment_type ?? '';

            $paymentCode = $this->resolveCode($paymentType, $raw);

            $method = PaymentMethod::where('code', $paymentCode)->first();
            if ($method) {
                DB::table('transactions')
                    ->where('id', $transaction->id)
                    ->update([
                        'payment_method_id' => $method->id,
                        'payment_method' => $method->method_name,
                    ]);
            } elseif (!empty($paymentCode)) {
                // Fallback readable name
                DB::table('transactions')
                    ->where('id', $transaction->id)
                    ->update([
                        'payment_method' => ucwords(str_replace(['_', '-'], ' ', $paymentCode)),
                    ]);
            }
        }

        // Step 2: For transactions that still have 'midtrans' as the payment_method
        // string but no payment record / id, set to a readable default.
        DB::table('transactions')
            ->where('payment_method', 'midtrans')
            ->whereNull('payment_method_id')
            ->update(['payment_method' => 'Midtrans']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse needed (data backfill is not reversible easily).
    }

    /**
     * Resolve the payment method code from a Midtrans payment_type + raw payload.
     */
    private function resolveCode(string $paymentType, array $raw): string
    {
        if ($paymentType === 'bank_transfer' && isset($raw['va_numbers'][0]['bank'])) {
            return strtolower($raw['va_numbers'][0]['bank']) . '_va';
        }
        if ($paymentType === 'bank_transfer' && isset($raw['permata_va_number'])) {
            return 'permata_va';
        }
        if ($paymentType === 'cstore' && isset($raw['store'])) {
            return strtolower($raw['store']);
        }
        if ($paymentType === 'echannel') {
            return 'echannel';
        }
        if (in_array($paymentType, [
            'qris',
            'gopay',
            'shopeepay',
            'credit_card',
            'akulaku',
            'dana',
            'ovo',
            'kredivo',
            'other_va',
            'danamon_online',
            'bca_klikpay',
            'bca_klikbca',
            'cimb_clicks',
            'bri_epay',
            'uob_ezpay',
        ])) {
            return $paymentType;
        }
        return $paymentType;
    }
};
