<?php

namespace App\Services;

use App\Models\Product;
use App\Support\StoreContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * Get products with filters
     */
    public function getProducts(array $filters = [], int $perPage = 15)
    {
        $query = Product::with('category', 'unit');

        // Search by name or barcode
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // Filter by category
        if (!empty($filters['category_id'])) {
            $query->byCategory($filters['category_id']);
        }

        // Filter by stock status
        if (!empty($filters['stock_status'])) {
            switch ($filters['stock_status']) {
                case 'low':
                    $query->lowStock();
                    break;
                case 'out':
                    $query->outOfStock();
                    break;
            }
        }

        // Sort
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate($perPage);
    }

    /**
     * Create product with image upload
     */
    public function createProduct(array $data, ?UploadedFile $image = null): Product
    {
        if ($image) {
            $data['image'] = $this->uploadImage($image);
        }

        return Product::create($data);
    }

    /**
     * Update product with image upload
     */
    public function updateProduct(Product $product, array $data, ?UploadedFile $image = null): Product
    {
        if ($image) {
            // Delete old image
            if ($product->image) {
                $this->deleteImage($product->image);
            }
            $data['image'] = $this->uploadImage($image);
        }

        $product->update($data);
        return $product->fresh();
    }

    /**
     * Delete product
     */
    public function deleteProduct(Product $product): bool
    {
        // Delete image if exists
        if ($product->image) {
            $this->deleteImage($product->image);
        }

        return $product->delete();
    }

    /**
     * Upload image
     */
    private function uploadImage(UploadedFile $image): string
    {
        $filename = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
        $image->storeAs('products', $filename, 'public');
        return 'products/' . $filename;
    }

    /**
     * Delete image
     */
    private function deleteImage(string $path): void
    {
        Storage::disk('public')->delete($path);
    }

    /**
     * Find product by barcode
     */
    public function findByBarcode(string $barcode): ?Product
    {
        return Product::where('barcode', $barcode)->first();
    }

    /**
     * Get low stock products
     */
    public function getLowStockProducts(int $perPage = 15)
    {
        return Product::with('category')
            ->lowStock()
            ->orderBy('stock', 'asc')
            ->paginate($perPage);
    }

    /**
     * Get produk terlaris (paling sering dibeli) dari transaksi yang selesai.
     * Dipakai halaman transaksi untuk tombol Favorit.
     */
    public function getBestSellingProducts(int $limit = 20)
    {
        $storeId = StoreContext::id();

        $sold = DB::table('transaction_details')
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->when($storeId !== null, fn ($q) => $q->where('transaction_details.store_id', $storeId))
            // Hitung semua transaksi yang tidak dibatalkan/gagal. Transaksi tunai dicatat
            // langsung tanpa perubahan status, jadi tidak boleh difilter 'completed' saja.
            ->whereNotIn('transactions.transaction_status', ['canceled', 'cancelled', 'failed', 'expired'])
            ->select(
                'transaction_details.product_id',
                DB::raw('SUM(transaction_details.qty) as total_sold')
            )
            ->groupBy('transaction_details.product_id')
            ->orderByDesc('total_sold')
            ->limit($limit)
            ->get();

        if ($sold->isEmpty()) {
            return collect();
        }

        $soldMap = $sold->pluck('total_sold', 'product_id');

        return Product::with('category', 'unit')
            ->whereIn('id', $sold->pluck('product_id'))
            ->get()
            ->each(function (Product $product) use ($soldMap) {
                $product->setAttribute('total_sold', (float) ($soldMap[$product->id] ?? 0));
            })
            ->sortByDesc(fn (Product $product) => $soldMap[$product->id] ?? 0)
            ->values();
    }
}
