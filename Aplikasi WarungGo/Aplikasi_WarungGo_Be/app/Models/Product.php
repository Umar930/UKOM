<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToStore, HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'category_id',
        'unit_id',
        'name',
        'barcode',
        'price',
        'cost_price',
        'stock',
        'min_stock',
        'image',
    ];

    public $timestamps = false;

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'stock' => 'float',
        'min_stock' => 'float',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Units::class, 'unit_id');
    }

    public function getFormattedStockAttribute()
    {
        return (float) $this->stock;
    }

    public function getFormattedMinStockAttribute()
    {
        return (float) $this->min_stock;
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Scopes
    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('stock', '<=', 0);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('barcode', 'like', "%{$search}%");
        });
    }

    // Helpers
    protected static function booted()
    {
        static::updated(function ($product) {
            if ($product->isDirty('stock')) {
                if ($product->stock <= 0 || $product->stock <= $product->min_stock) {
                    // Notifikasi stok hanya untuk pemilik/admin warung yang sama.
                    $storeId = $product->store_id ?: \App\Support\StoreContext::id();
                    $userIds = User::idsForStore($storeId);

                    $usersToNotify = empty($userIds)
                        ? collect()
                        : User::whereIn('id', $userIds)
                            ->whereIn('role', [User::ROLE_OWNER, User::ROLE_KASIR])
                            ->get();

                    foreach ($usersToNotify as $notifyUser) {
                        \App\Models\Notification::createProductAlertNotification($notifyUser, $product);
                    }
                }
            }
        });
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function decreaseStock(float $qty): void
    {
        $this->stock -= $qty;
        $this->save();
    }

    public function increaseStock(float $qty): void
    {
        $this->stock += $qty;
        $this->save();
    }

    public function getProfit(): float
    {
        return $this->price - $this->cost_price;
    }
}


