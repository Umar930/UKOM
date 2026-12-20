<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use BelongsToStore, HasFactory;

    protected $fillable = [
        'store_id',
        'user_id',
        'type',
        'title',
        'message',
        'data',
        'is_read',
    ];

    public $timestamps = false;

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
        'data' => 'array',
    ];

    // Constants for notification types
    const TYPE_PRODUCT_ALERT = 'product_alert';
    const TYPE_TRANSACTION = 'transaction';
    const TYPE_USER_ALERT = 'user_alert';
    const TYPE_NEW_ORDER = 'new_order';

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    // Helpers
    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    public static function createProductAlertNotification(User $user, Product $product): self
    {
        $status = $product->stock == 0 ? 'Habis' : 'Menipis';
        
        return self::create([
            'store_id' => $product->store_id ?: \App\Support\StoreContext::id(),
            'user_id' => $user->id,
            'type' => self::TYPE_PRODUCT_ALERT,
            'title' => 'Stok Produk ' . $status,
            'message' => "Produk {$product->name} stok {$status}. Sisa: {$product->stock}",
            'data' => [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'stock' => $product->stock,
                'status' => $status
            ]
        ]);
    }

    public static function createTransactionNotification(User $user, Transaction $transaction, string $status = 'Berhasil'): self
    {
        return self::create([
            'store_id' => $transaction->store_id ?: \App\Support\StoreContext::id(),
            'user_id' => $user->id,
            'type' => self::TYPE_TRANSACTION,
            'title' => 'Transaksi ' . $status,
            'message' => "Transaksi {$transaction->invoice_code} {$status}. Total: Rp " . number_format($transaction->total_price, 0, ',', '.'),
            'data' => [
                'transaction_id' => $transaction->id,
                'invoice_code' => $transaction->invoice_code,
                'total_price' => $transaction->total_price,
                'status' => strtolower($status),
                'user_name' => $transaction->user ? $transaction->user->name : ($user->name ?? 'Guest'),
                'user_email' => $transaction->user ? $transaction->user->email : ($user->email ?? '-'),
                'payment_method' => $transaction->paymentMethod ? $transaction->paymentMethod->method_name : '-'
            ]
        ]);
    }

        public static function createNewOrderNotification(User $user, Transaction $transaction): self
    {
        $status = $transaction->payment_status === 'paid' ? 'Lunas' : 'Belum Lunas';
        return self::create([
            'store_id' => $transaction->store_id ?: \App\Support\StoreContext::id(),
            'user_id' => $user->id,
            'type' => self::TYPE_NEW_ORDER,
            'title' => 'Pesanan Baru',
            'message' => "Pesanan baru {$transaction->invoice_code} Rp " . number_format($transaction->total_price, 0, ',', '.'),
            'data' => [
                'transaction_id' => $transaction->id,
                'invoice_code' => $transaction->invoice_code,
                'total_price' => $transaction->total_price,
                'status' => $status,
                'user_name' => $transaction->user ? $transaction->user->name : '-',
                'user_email' => $transaction->user ? $transaction->user->email : '-'
            ]
        ]);
    }

    public static function createUserAlertNotification(User $owner, User $subjectUser, string $action): self
    {
        $title = $action === 'added' ? 'User Baru Ditambahkan' : 'User Dihapus';
        $message = $action === 'added' 
            ? "User {$subjectUser->name} telah ditambahkan sebagai {$subjectUser->role}."
            : "User {$subjectUser->name} sebagai {$subjectUser->role} telah dihapus dari sistem.";

        return self::create([
            'store_id' => \App\Support\StoreContext::id() ?? $owner->resolveStoreId(),
            'user_id' => $owner->id,
            'type' => self::TYPE_USER_ALERT,
            'title' => $title,
            'message' => $message,
            'data' => [
                'user_id' => $subjectUser->id,
                'user_name' => $subjectUser->name,
                'user_email' => $subjectUser->email,
                'action' => $action
            ]
        ]);
    }
}


