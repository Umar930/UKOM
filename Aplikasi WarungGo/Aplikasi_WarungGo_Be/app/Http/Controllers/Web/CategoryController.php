<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Get all categories
     */
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        
        return view('pages.categories', compact('categories'));
    }

    /**
     * Store a new category
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        $category = Category::create($validated);

        ActivityLogger::log('category.created', 'Menambahkan kategori: ' . $category->name, subject: $category);

        return redirect()->back()->with('success', 'Kategori berhasil ditambahkan!');
    }

    /**
     * Update a category
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update($validated);

        ActivityLogger::log('category.updated', 'Memperbarui kategori: ' . $category->name, subject: $category);

        return redirect()->back()->with('success', 'Kategori berhasil diupdate!');
    }

    /**
     * Delete a category
     */
    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            return redirect()->back()->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk!');
        }

        $name = $category->name;
        $category->delete();

        ActivityLogger::log('category.deleted', 'Menghapus kategori: ' . $name, subject: $category);

        return redirect()->back()->with('success', 'Kategori berhasil dihapus!');
    }
}
