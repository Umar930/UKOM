<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseController
{
    public function __construct(
        private ProductService $productService
    ) {}

    /**
     * Get all products
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        
        $filters = [
            'search' => $request->input('search'),
            'category_id' => $request->input('category_id'),
            'stock_status' => $request->input('stock_status'), // low, out
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_order' => $request->input('sort_order', 'desc'),
        ];

        $products = $this->productService->getProducts($filters, $perPage);

        return $this->successResponse($products);
    }

    /**
     * Create product
     * 
     * @param StoreProductRequest $request
     * @return JsonResponse
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $image = $request->file('image');

        $product = $this->productService->createProduct($data, $image);

        return $this->createdResponse($product->load('category', 'unit'), 'Produk berhasil dibuat');
    }

    /**
     * Get product detail
     * 
     * @param Product $product
     * @return JsonResponse
     */
    public function show(Product $product): JsonResponse
    {
        if ($denied = $this->ensureSameStore($product)) {
            return $denied;
        }

        return $this->successResponse($product->load('category','unit'));
    }

    /**
     * Update product
     * 
     * @param UpdateProductRequest $request
     * @param Product $product
     * @return JsonResponse
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if ($denied = $this->ensureSameStore($product)) {
            return $denied;
        }

        $data = $request->validated();
        $image = $request->file('image');

        $product = $this->productService->updateProduct($product, $data, $image);

        return $this->successResponse($product->load('category', 'unit'), 'Produk berhasil diperbarui');
    }

    /**
     * Delete product
     * 
     * @param Product $product
     * @return JsonResponse
     */
    public function destroy(Product $product): JsonResponse
    {
        if ($denied = $this->ensureSameStore($product)) {
            return $denied;
        }

        $this->productService->deleteProduct($product);

        return $this->successResponse(null, 'Produk berhasil dihapus');
    }

    /**
     * Find product by barcode
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function findByBarcode(Request $request): JsonResponse
    {
        $request->validate([
            'barcode' => ['required', 'string'],
        ]);

        $product = $this->productService->findByBarcode($request->barcode);

        if (!$product) {
            return $this->notFoundResponse('Produk dengan barcode tersebut tidak ditemukan');
        }

        return $this->successResponse($product->load('category', 'unit'));
    }

    /**
     * Get low stock products
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function lowStock(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $products = $this->productService->getLowStockProducts($perPage);

        return $this->successResponse($products);
    }

    /**
     * Get produk terlaris / paling sering dibeli (untuk tombol Favorit di halaman transaksi)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bestSellers(Request $request): JsonResponse
    {
        $limit = (int) $request->input('limit', 20);
        if ($limit < 1) {
            $limit = 20;
        }

        $products = $this->productService->getBestSellingProducts($limit);

        return $this->successResponse($products);
    }
}
