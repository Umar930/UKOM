<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'barcode' => $this->barcode,
            'price' => (float) $this->price,
            'price_formatted' => 'Rp ' . number_format($this->price, 0, ',', '.'),
            'cost_price' => (float) $this->cost_price,
            'cost_price_formatted' => 'Rp ' . number_format($this->cost_price, 0, ',', '.'),
            'profit' => (float) ($this->price - $this->cost_price),
            'profit_formatted' => 'Rp ' . number_format($this->price - $this->cost_price, 0, ',', '.'),
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
            'is_low_stock' => $this->stock <= $this->min_stock,
            'is_out_of_stock' => $this->stock <= 0,
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'unit' => $this->unit ? [
            'id' => $this->unit->id,
                'name' => $this->unit->name,
                'symbol' => $this->unit->symbol,
                'is_decimal' => (bool) $this->unit->is_decimal,] : null,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
