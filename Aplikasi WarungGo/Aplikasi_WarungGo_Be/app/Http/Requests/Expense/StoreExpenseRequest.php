<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(['owner', 'admin']);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['nullable', 'string', 'max:100'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'expense_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengeluaran wajib diisi',
            'title.max' => 'Judul pengeluaran maksimal 150 karakter',
            'amount.string' => 'Jumlah barang harus berupa teks, mis. "2 dus" atau "5 kg"',
            'total_price.required' => 'Total harga pengeluaran wajib diisi',
            'total_price.numeric' => 'Total harga harus berupa angka',
            'total_price.min' => 'Total harga tidak boleh negatif',
            'expense_date.date' => 'Format tanggal tidak valid',
        ];
    }
}
