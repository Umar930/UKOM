<?php

namespace App\Http\Requests\Product;

use App\Support\StoreContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Samakan dengan route: owner & kasir warung boleh mengelola produk.
        return $this->user()->hasRole(['owner', 'kasir', 'admin']);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'name' => ['required', 'string', 'max:150'],
            // Barcode hanya wajib unik di dalam satu warung.
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('store_id', StoreContext::id()),
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih',
            'unit_id.required' => ['Satuan Unit wajib dipilih'],
            'category_id.exists' => 'Kategori tidak ditemukan',
            'name.required' => 'Nama produk wajib diisi',
            'name.max' => 'Nama produk maksimal 150 karakter',
            'barcode.unique' => 'Barcode sudah digunakan',
            'price.required' => 'Harga jual wajib diisi',
            'price.min' => 'Harga jual tidak boleh negatif',
            'cost_price.required' => 'Harga modal wajib diisi',
            'cost_price.min' => 'Harga modal tidak boleh negatif',
            'stock.required' => 'Stok wajib diisi',
            'stock.min' => 'Stok tidak boleh negatif',
            'image.image' => 'File harus berupa gambar',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif',
            'image.max' => 'Ukuran gambar maksimal 2MB',
        ];
    }
}
