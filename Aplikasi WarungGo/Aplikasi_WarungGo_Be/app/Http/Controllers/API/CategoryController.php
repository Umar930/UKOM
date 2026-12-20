<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends BaseController
{
    /**
     * Get all categories
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        
        $query = Category::withCount('products');

        // Search
        if ($request->has('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        // Check if pagination is needed
        if ($request->input('all') === 'true') {
            $categories = $query->orderBy('name')->get();
        } else {
            $categories = $query->orderBy('name')->paginate($perPage);
        }

        return $this->successResponse($categories);
    }

    /**
     * Create category
     * 
     * @param StoreCategoryRequest $request
     * @return JsonResponse
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create([
            'name' => $request->name,
        ]);

        return $this->createdResponse($category, 'Kategori berhasil dibuat');
    }

    /**
     * Get category detail
     * 
     * @param Category $category
     * @return JsonResponse
     */
    public function show(Category $category): JsonResponse
    {
        return $this->successResponse($category->loadCount('products'));
    }

    /**
     * Update category
     * 
     * @param UpdateCategoryRequest $request
     * @param Category $category
     * @return JsonResponse
     */
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update([
            'name' => $request->name,
        ]);

        return $this->successResponse($category, 'Kategori berhasil diperbarui');
    }

    /**
     * Delete category
     * 
     * @param Category $category
     * @return JsonResponse
     */
    public function destroy(Category $category): JsonResponse
    {
        // Check if category has products
        if ($category->products()->count() > 0) {
            return $this->errorResponse('Kategori masih memiliki produk. Hapus atau pindahkan produk terlebih dahulu.', 400);
        }

        $category->delete();

        return $this->successResponse(null, 'Kategori berhasil dihapus');
    }
}
