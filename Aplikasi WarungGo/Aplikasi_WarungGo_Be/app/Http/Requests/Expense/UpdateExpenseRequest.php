<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(['owner', 'admin']);
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:150'],
            'amount' => ['nullable', 'string', 'max:100'],
            'total_price' => ['sometimes', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'expense_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.max' => 'Judul pengeluaran maksimal 150 karakter',
            'amount.string' => 'Jumlah barang harus berupa teks, mis. "2 dus" atau "5 kg"',
            'total_price.numeric' => 'Total harga harus berupa angka',
            'total_price.min' => 'Total harga tidak boleh negatif',
            'expense_date.date' => 'Format tanggal tidak valid',
        ];
    }
}
