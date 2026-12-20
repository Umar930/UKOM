<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Support\StoreContext;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class BaseController extends Controller
{
    use ApiResponse;

    /**
     * Pastikan model yang ter-bind pada route memang milik toko user yang login.
     *
     * Route model binding berjalan sebelum middleware store.context, jadi global
     * scope toko belum aktif saat model di-resolve. Guard ini menutup celah
     * tersebut (mis. kasir membuka produk milik warung lain lewat URL id).
     */
    protected function ensureSameStore(?Model $model, string $message = 'Data tidak ditemukan pada warung Anda'): ?JsonResponse
    {
        if (! $model) {
            return $this->notFoundResponse('Data tidak ditemukan');
        }

        if (! $model->belongsToStoreId(StoreContext::id())) {
            return $this->notFoundResponse($message);
        }

        return null;
    }
}
