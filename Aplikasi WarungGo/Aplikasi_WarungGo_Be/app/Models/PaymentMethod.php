<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'method_name',
        'code',
        'icon_url',
    ];

    public $timestamps = false;

    /** Kode metode pembayaran piutang/kasbon. */
    public const CODE_RECEIVABLE = 'receivable';

    public const CODE_CASH = 'cash';

    // Relationships
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Apakah metode ini dicatat sebagai piutang (belum dibayar)?
     *
     * Dicek dari code maupun nama metode agar "Piutang / Kasbon", "Kredit",
     * ataupun "Hutang" versi lama tetap terdeteksi.
     */
    public function isReceivable(): bool
    {
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->method_name);

        if (in_array($code, ['receivable', 'credit', 'piutang', 'kasbon', 'hutang'], true)) {
            return true;
        }

        foreach (['piutang', 'kasbon', 'hutang', 'kredit'] as $keyword) {
            if (str_contains($name, $keyword) || str_contains($code, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /** Apakah metode ini pembayaran tunai? */
    public function isCash(): bool
    {
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->method_name);

        return $code === self::CODE_CASH
            || $code === 'tunai'
            || str_contains($name, 'cash')
            || str_contains($name, 'tunai');
    }
}
