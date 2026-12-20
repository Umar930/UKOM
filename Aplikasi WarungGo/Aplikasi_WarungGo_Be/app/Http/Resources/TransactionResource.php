<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_code' => $this->invoice_code,
            'total_price' => (float) $this->total_price,
            'total_price_formatted' => 'Rp ' . number_format($this->total_price, 0, ',', '.'),
            'paid_amount' => (float) $this->paid_amount,
            'paid_amount_formatted' => 'Rp ' . number_format($this->paid_amount, 0, ',', '.'),
            'change_amount' => (float) $this->change_amount,
            'change_amount_formatted' => 'Rp ' . number_format($this->change_amount, 0, ',', '.'),
            'transaction_date' => $this->transaction_date?->format('Y-m-d H:i:s'),
            'user' => new UserResource($this->whenLoaded('user')),
            'payment_method' => new PaymentMethodResource($this->whenLoaded('paymentMethod')),
            'details' => TransactionDetailResource::collection($this->whenLoaded('details')),
            'items_count' => $this->whenLoaded('details', fn() => $this->details->sum('qty')),
        ];
    }
}
