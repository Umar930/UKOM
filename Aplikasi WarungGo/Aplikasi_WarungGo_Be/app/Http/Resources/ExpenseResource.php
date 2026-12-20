<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'amount' => $this->amount,
            'total_price' => (float) $this->total_price,
            'total_price_formatted' => 'Rp ' . number_format((float) $this->total_price, 0, ',', '.'),
            'note' => $this->note,
            'expense_date' => $this->expense_date?->format('Y-m-d H:i:s'),
        ];
    }
}
