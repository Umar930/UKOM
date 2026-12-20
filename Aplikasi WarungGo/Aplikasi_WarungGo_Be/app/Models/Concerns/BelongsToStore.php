<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membuat model ikut terikat pada satu toko (store_id).
 *
 * - Saat insert: store_id otomatis diisi dari toko user yang login.
 * - Saat query: hanya data milik toko tersebut yang terambil (global scope).
 *   Bila tidak ada konteks toko (admin web, webhook Midtrans, console) maka
 *   tidak ada filter.
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $builder) {
            $storeId = StoreContext::id();

            if ($storeId !== null) {
                $builder->where($builder->getModel()->getTable() . '.store_id', $storeId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->store_id) && ($storeId = StoreContext::id()) !== null) {
                $model->store_id = $storeId;
            }
        });

        // Data lama tanpa store_id ikut dirapikan saat pertama kali diubah.
        static::updating(function ($model) {
            if (empty($model->store_id) && ($storeId = StoreContext::id()) !== null) {
                $model->store_id = $storeId;
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function scopeForStore(Builder $query, ?int $storeId): Builder
    {
        if ($storeId === null) {
            return $query;
        }

        return $query->where($this->getTable() . '.store_id', $storeId);
    }

    public function belongsToStoreId(?int $storeId): bool
    {
        // Tanpa konteks toko (admin / console / webhook) tidak ada filter.
        if ($storeId === null) {
            return true;
        }

        // Data lama yang belum punya store_id dianggap milik toko mana pun
        // sehingga tetap bisa diperbaiki (store_id diisi saat disimpan).
        if ($this->store_id === null) {
            return true;
        }

        return (int) $this->store_id === (int) $storeId;
    }
}
