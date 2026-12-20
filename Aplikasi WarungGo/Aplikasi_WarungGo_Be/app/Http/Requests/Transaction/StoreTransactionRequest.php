<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // All authenticated users can create transactions
    }

    public function rules(): array
    {
        return [
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method_id.required' => 'Metode pembayaran wajib dipilih',
            'payment_method_id.exists' => 'Metode pembayaran tidak ditemukan',
            'paid_amount.required' => 'Jumlah bayar wajib diisi',
            'paid_amount.min' => 'Jumlah bayar tidak boleh negatif',
            'items.required' => 'Produk wajib dipilih',
            'items.min' => 'Minimal 1 produk harus dipilih',
            'items.*.product_id.required' => 'ID produk wajib diisi',
            'items.*.product_id.exists' => 'Produk tidak ditemukan',
            'items.*.qty.required' => 'Jumlah produk wajib diisi',
            'items.*.qty.min' => 'Jumlah produk minimal 1',
        ];
    }
}
