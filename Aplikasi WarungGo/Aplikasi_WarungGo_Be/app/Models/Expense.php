<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToStore, HasFactory;

    protected $fillable = [
        'store_id',
        'title',
        'amount',
        'total_price',
        'note',
        'expense_date',
    ];

    public $timestamps = false;

    protected $casts = [
        'total_price' => 'decimal:2',
        'expense_date' => 'datetime',
    ];

    // Scopes
    public function scopeToday($query)
    {
        return $query->whereDate('expense_date', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('expense_date', now()->month)
                     ->whereYear('expense_date', now()->year);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('expense_date', [$startDate, $endDate]);
    }
}
