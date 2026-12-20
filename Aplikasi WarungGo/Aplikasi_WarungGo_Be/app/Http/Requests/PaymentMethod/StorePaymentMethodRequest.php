<?php

namespace App\Http\Requests\PaymentMethod;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(['owner', 'admin']);
    }

    public function rules(): array
    {
        return [
            'method_name' => ['required', 'string', 'max:50', 'unique:payment_methods,method_name'],
        ];
    }

    public function messages(): array
    {
        return [
            'method_name.required' => 'Nama metode pembayaran wajib diisi',
            'method_name.max' => 'Nama metode pembayaran maksimal 50 karakter',
            'method_name.unique' => 'Metode pembayaran sudah ada',
        ];
    }
}
