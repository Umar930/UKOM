<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionDetail extends Model
{
    use BelongsToStore, HasFactory;

    protected $fillable = [
        'store_id',
        'transaction_id',
        'product_id',
        'product_name',
        'qty',
        'price',
        'subtotal',
    ];

    public $timestamps = true;

    protected $casts = [
        'qty' => 'float',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    // Relationships
    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Helpers
    public function getProfit(): float
    {
        return ($this->price - $this->product->cost_price) * $this->qty;
    }
}
