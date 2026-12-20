<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\PaymentMethod\StorePaymentMethodRequest;
use App\Http\Requests\PaymentMethod\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends BaseController
{
    /**
     * Get all payment methods
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $paymentMethods = PaymentMethod::orderByRaw("
                method_name = 'Cash' ASC,
                code = 'qris' DESC
            ")
            ->orderBy('method_name')
            ->get()
            ->map(fn($pm) => new \App\Http\Resources\PaymentMethodResource($pm));

        return $this->successResponse($paymentMethods);
    }

    /**
     * Create payment method
     * 
     * @param StorePaymentMethodRequest $request
     * @return JsonResponse
     */
    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $paymentMethod = PaymentMethod::create([
            'method_name' => $request->method_name,
        ]);

        return $this->createdResponse($paymentMethod, 'Metode pembayaran berhasil dibuat');
    }

    /**
     * Get payment method detail
     * 
     * @param PaymentMethod $paymentMethod
     * @return JsonResponse
     */
    public function show(PaymentMethod $paymentMethod): JsonResponse
    {
        return $this->successResponse($paymentMethod);
    }

    /**
     * Update payment method
     * 
     * @param UpdatePaymentMethodRequest $request
     * @param PaymentMethod $paymentMethod
     * @return JsonResponse
     */
    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->update([
            'method_name' => $request->method_name,
        ]);

        return $this->successResponse($paymentMethod, 'Metode pembayaran berhasil diperbarui');
    }

    /**
     * Delete payment method
     * 
     * @param PaymentMethod $paymentMethod
     * @return JsonResponse
     */
    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        // Check if payment method is used in transactions
        if ($paymentMethod->transactions()->count() > 0) {
            return $this->errorResponse('Metode pembayaran masih digunakan dalam transaksi', 400);
        }

        $paymentMethod->delete();

        return $this->successResponse(null, 'Metode pembayaran berhasil dihapus');
    }
}
