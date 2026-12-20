<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use BelongsToStore, HasFactory;

    protected $fillable = [
        'store_id',
        'invoice_code',
        'user_id',
        'total_price',
        'payment_method_id',
        'payment_method',
        'payment_status',
        'transaction_status',
        'payment_token',
        'payment_url',
        'midtrans_order_id',
        'paid_at',
        'paid_amount',
        'change_amount',
        'transaction_date',
    ];

    public $timestamps = true;

    protected $casts = [
        'total_price' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'transaction_date' => 'datetime',
        'paid_at' => 'datetime',
    ];

    // Relationships
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Scopes
    public function scopeToday($query)
    {
        return $query->whereDate('transaction_date', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('transaction_date', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByPaymentMethod($query, $paymentMethodId)
    {
        return $query->where('payment_method_id', $paymentMethodId);
    }

    // Helpers
    public static function generateInvoiceCode(): string
    {
        $date = now()->format('Ymd');

        // Ambil invoice code terbaru untuk tanggal hari ini (INV-YYYYMMDD-XXXX).
        // Query berdasarkan prefix tanggal invoice (bukan transaction_date) agar
        // tidak bentrok dengan data lama yang transaction_date-nya tidak sinkron.
        // invoice_code unik secara global, jadi urutan tetap dihitung lintas toko.
        $latestTransaction = self::withoutGlobalScope('store')
            ->where('invoice_code', 'like', "INV-{$date}-%")
            ->orderBy('invoice_code', 'desc')
            ->lockForUpdate()
            ->first();

        if ($latestTransaction && preg_match('/INV-\d{8}-(\d{4})/', $latestTransaction->invoice_code, $matches)) {
            $number = intval($matches[1]) + 1;
        } else {
            $number = 1;
        }

        return sprintf("INV-%s-%04d", $date, $number);
    }

    public function getTotalProfit(): float
    {
        return $this->details->sum(function ($detail) {
            return ($detail->price - $detail->product->cost_price) * $detail->qty;
        });
    }
}
