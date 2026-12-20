<?php

namespace App\Http\Requests\PaymentMethod;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(['owner', 'admin']);
    }

    public function rules(): array
    {
        return [
            'method_name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('payment_methods', 'method_name')->ignore($this->route('payment_method')),
            ],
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
