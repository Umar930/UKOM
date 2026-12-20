<?php

namespace App\Http\Requests\Product;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Samakan dengan route: owner & kasir warung boleh mengelola produk.
        return $this->user()->hasRole(['owner', 'kasir', 'admin']);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'name' => ['sometimes', 'string', 'max:150'],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->where('store_id', StoreContext::id())
                    ->ignore($this->route('product')),
            ],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'cost_price' => ['sometimes', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Kategori tidak ditemukan',
            'unit_id.exists' => 'Satuan unit tidak ditemukan',
            'name.max' => 'Nama produk maksimal 150 karakter',
            'barcode.unique' => 'Barcode sudah digunakan',
            'price.min' => 'Harga jual tidak boleh negatif',
            'cost_price.min' => 'Harga modal tidak boleh negatif',
            'stock.min' => 'Stok tidak boleh negatif',
            'image.image' => 'File harus berupa gambar',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif',
            'image.max' => 'Ukuran gambar maksimal 2MB',
        ];
    }
}
