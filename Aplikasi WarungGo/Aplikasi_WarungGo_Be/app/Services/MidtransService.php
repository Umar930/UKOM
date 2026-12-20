<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    protected $serverKey;
    protected $isProduction;
    protected $baseUrl;

    public function __construct()
    {
        $this->serverKey = config('midtrans.server_key');
        $this->isProduction = config('midtrans.is_production');
        $this->baseUrl = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';
    }

    /**
     * Create a new Midtrans transaction
     * 
     * @param \App\Models\Transaction $transaction
     * @param array $items
     * @param array $customer
     * @return array
     */
    public function createTransaction($transaction, $items, $customer)
    {
        $validMidtransCodes = [
            'credit_card',
            'gopay',
            'shopeepay',
            'qris',
            'bank_transfer',
            'bca_va',
            'bni_va',
            'bri_va',
            'cimb_va',
            'permata_va',
            'echannel',
            'other_va',
            'indomaret',
            'alfamart',
            'akulaku',
            'kredivo',
            'danamon_online',
            'cimb_clicks',
            'bca_klikpay',
            'bca_klikbca',
            'bri_epay',
            'uob_ezpay'
        ];

        $rawCodes = \App\Models\PaymentMethod::whereNotNull('code')
            ->where('code', '!=', 'cash')
            ->pluck('code')
            ->toArray();

        $enabledPayments = array_values(array_intersect($rawCodes, $validMidtransCodes));

        // Always guarantee QRIS is present in the enabled payments for online payment
        if (!in_array('qris', $enabledPayments)) {
            $enabledPayments[] = 'qris';
        }
        if (!in_array('gopay', $enabledPayments)) {
            $enabledPayments[] = 'gopay';
        }
        if (!in_array('shopeepay', $enabledPayments)) {
            $enabledPayments[] = 'shopeepay';
        }

        $normalizedItems = [];
        $calculatedTotal = 0;

        foreach ($items as $item) {
            $qty = (float) ($item['quantity'] ?? $item['qty'] ?? 1);
            $unitPrice = (float) ($item['price'] ?? 0);
            $itemName = $item['name'] ?? 'Produk';

            // Jika qty bilangan bulat (misal 2 pcs), kirim apa adanya
            if (fmod($qty, 1.0) === 0.0 && $qty >= 1) {
                $intQty = (int) $qty;
                $intPrice = (int) round($unitPrice);
                $normalizedItems[] = [
                    'id'       => (string) ($item['id'] ?? uniqid()),
                    'price'    => $intPrice,
                    'quantity' => $intQty,
                    'name'     => mb_substr($itemName, 0, 50),
                ];
                $calculatedTotal += $intPrice * $intQty;
            } else {
                // Jika qty desimal/eceran (misal 1.5 kg), kirim sebagai 1 paket seharga subtotalnya
                $subtotal = (int) round($qty * $unitPrice);
                $formattedQty = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
                $label = "{$itemName} ({$formattedQty})";

                $normalizedItems[] = [
                    'id'       => (string) ($item['id'] ?? uniqid()),
                    'price'    => $subtotal,
                    'quantity' => 1,
                    'name'     => mb_substr($label, 0, 50),
                ];
                $calculatedTotal += $subtotal;
            }
        }

        // Jika ada selisih akibat diskon/pajak, sesuaikan agar gross_amount == sum(item_details)
        $grossAmount = (int) round($transaction->total_price);
        if ($calculatedTotal !== $grossAmount) {
            $diff = $grossAmount - $calculatedTotal;
            $normalizedItems[] = [
                'id'       => 'ADJUSTMENT',
                'price'    => $diff,
                'quantity' => 1,
                'name'     => $diff < 0 ? 'Diskon' : 'Pajak / Biaya Tambahan',
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $transaction->midtrans_order_id ?? $transaction->invoice_code,
                'gross_amount' => $grossAmount,
            ],
            'item_details'     => $normalizedItems,
            'customer_details' => $customer,
            'callbacks'        => [
                'finish' => 'warunggo://payment-finish',
            ],
        ];

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->post("{$this->baseUrl}/transactions", $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'snap_token' => $response->json('token'),
                    'redirect_url' => $response->json('redirect_url'),
                    'order_id' => $transaction->midtrans_order_id ?? $transaction->invoice_code,
                ];
            }

            Log::error('Midtrans Create Transaction Error', [
                'payload' => $payload,
                'response' => $response->json()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to create transaction with Midtrans.',
                'error' => $response->json()
            ];
        } catch (\Exception $e) {
            Log::error('Midtrans Exception', ['message' => $e->getMessage()]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get transaction status from Midtrans API
     * 
     * @param string $orderId
     * @return array
     */
    public function getTransactionStatus($orderId)
    {
        $apiUrl = $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->get("{$apiUrl}/{$orderId}/status");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Midtrans Check Status Exception', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Handle webhook payload verification
     * 
     * @param array $payload
     * @return bool
     */
    public function verifyWebhookSignature($payload)
    {
        $orderId = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $signatureKey = $payload['signature_key'] ?? '';

        $calculatedSignature = hash("sha512", $orderId . $statusCode . $grossAmount . $this->serverKey);

        return $calculatedSignature === $signatureKey;
    }
}
