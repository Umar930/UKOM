package com.umar.warunggo.data.repository

import android.util.Log
import com.umar.warunggo.data.api.BackendCategoryDto
import com.umar.warunggo.data.api.BackendProductDto
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.backendCategoryName
import org.json.JSONObject
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import com.umar.warunggo.data.model.UnitDto

/**
 * Product Repository - Singleton
 * Central data source for products across the app
 */
object ProductRepository {

    private val _products = MutableStateFlow<List<Product>>(emptyList())
    val products: StateFlow<List<Product>> = _products.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    /**
     * Ambil data dari backend
     */
    suspend fun fetchProducts(search: String? = null, category: ProductCategory? = null) {
        _isLoading.value = true
        _error.value = null
        try {
            val response = RetrofitClient.instance.getProducts(
                search = search,
                categoryId = null,
                perPage = 1000
            )
            if (response.isSuccessful) {
                val backendProducts = response.body()?.data?.data.orEmpty()
                _products.value = backendProducts.map { it.toUiProduct() }
            } else {
                _error.value = "Gagal memuat produk: ${response.code()}"
            }
        } catch (e: Exception) {
            _error.value = "Koneksi bermasalah: ${e.message}"
            Log.e("ProductRepository", "Fetch error: ${e.message}", e)
        } finally {
            _isLoading.value = false
        }
    }

    /**
     * Get product by ID dari memory
     */
    fun getProductById(id: String): Product? {
        return _products.value.find { it.id == id }
    }

    /**
     * Add new product ke backend dengan dukungan GAMBAR (Multipart)
     */
    suspend fun addProduct(
        name: String,
        price: Double,
        costPrice: Double,
        stock: Double,
        categoryId: String,
        unitId: String?,
        imagePart: MultipartBody.Part?
    ): Result<Product> {
        return try {
            val nameBody = name.toRequestBody("text/plain".toMediaTypeOrNull())
            val priceBody = price.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val costPriceBody = costPrice.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val stockBody = stock.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val catIdBody = categoryId.toRequestBody("text/plain".toMediaTypeOrNull())
            val unitIdBody = unitId?.takeIf { it.isNotBlank() }
                ?.toRequestBody("text/plain".toMediaTypeOrNull())

            val response = RetrofitClient.instance.createProductWithImage(
                name = nameBody,
                price = priceBody,
                costPrice = costPriceBody,
                stock = stockBody,
                categoryId = catIdBody,
                unitId = unitIdBody,
                image = imagePart
            )

            val body = response.body()

            if (response.isSuccessful && body?.data != null) {
                val newProduct = body.data!!.toUiProduct()
                _products.value = _products.value + newProduct
                Result.success(newProduct)
            } else {
                val message = parseErrorMessage(response.errorBody()?.string())
                    ?: body?.message?.takeIf { it.isNotBlank() }
                    ?: "Gagal menyimpan produk (kode ${response.code()})"
                Log.e("ProductRepository", "Add gagal: $message")
                Result.failure(Exception(message))
            }
        } catch (e: Exception) {
            Log.e("ProductRepository", "Add error: ${e.message}", e)
            Result.failure(Exception(e.message ?: "Terjadi kesalahan saat menyimpan produk"))
        }
    }

    /**
     * Update existing product ke backend dengan dukungan GAMBAR (Multipart)
     */
    suspend fun updateProduct(
        id: String,
        name: String,
        price: Double,
        costPrice: Double,
        stock: Double,
        categoryId: String,
        unitId: String?,
        imagePart: MultipartBody.Part?
    ): Result<Product> {
        return try {
            val nameBody = name.toRequestBody("text/plain".toMediaTypeOrNull())
            val priceBody = price.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val costPriceBody = costPrice.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val stockBody = stock.toString().toRequestBody("text/plain".toMediaTypeOrNull())
            val catIdBody = categoryId.toRequestBody("text/plain".toMediaTypeOrNull())
            val unitIdBody = unitId?.takeIf { it.isNotBlank() }
                ?.toRequestBody("text/plain".toMediaTypeOrNull())

            val response = RetrofitClient.instance.updateProductWithImage(
                id = id,
                name = nameBody,
                price = priceBody,
                costPrice = costPriceBody,
                stock = stockBody,
                categoryId = catIdBody,
                unitId = unitIdBody,
                image = imagePart,
                method = "PUT".toRequestBody("text/plain".toMediaTypeOrNull())
            )

            val body = response.body()

            if (response.isSuccessful && body?.data != null) {
                val updatedProduct = body.data!!.toUiProduct()
                _products.value = _products.value.map {
                    if (it.id == id) updatedProduct else it
                }
                Result.success(updatedProduct)
            } else {
                val message = parseErrorMessage(response.errorBody()?.string())
                    ?: body?.message?.takeIf { it.isNotBlank() }
                    ?: "Gagal memperbarui produk (kode ${response.code()})"
                Log.e("ProductRepository", "Update gagal: $message")
                Result.failure(Exception(message))
            }
        } catch (e: Exception) {
            Log.e("ProductRepository", "Update error: ${e.message}", e)
            Result.failure(Exception(e.message ?: "Terjadi kesalahan saat memperbarui produk"))
        }
    }

    /**
     * Delete product dari backend
     */
    suspend fun deleteProduct(productId: String): Boolean {
        try {
            val response = RetrofitClient.instance.deleteProduct(productId)
            if (response.isSuccessful) {
                _products.value = _products.value.filter { it.id != productId }
                return true
            }
        } catch (e: Exception) {
            Log.e("ProductRepository", "Delete error: ${e.message}", e)
        }
        return false
    }

    /**
     * Cache search & filters secara lokal
     */
    fun searchProducts(query: String): List<Product> {
        if (query.isBlank()) return _products.value
        return _products.value.filter {
            it.name.contains(query, ignoreCase = true)
        }
    }

    fun filterByCategory(category: ProductCategory?): List<Product> {
        if (category == null) return _products.value
        return _products.value.filter { it.category == category }
    }

    fun getAvailableProducts(): List<Product> {
        return _products.value.filter { it.stock > 0 }
    }

    suspend fun fetchUnits(): List<UnitDto> {
        return try {
            val response = RetrofitClient.instance.getUnits()
            if (response.isSuccessful) response.body()?.data ?: emptyList() else emptyList()
        } catch (e: Exception) {
            emptyList()
        }
    }

    /**
     * Ambil produk terlaris (paling sering dibeli) dari backend.
     * Urutan dari backend (total terjual terbanyak) dipertahankan.
     */
    suspend fun fetchBestSellers(limit: Int = 20): List<Product> {
        return try {
            val response = RetrofitClient.instance.getBestSellers(limit = limit)
            if (response.isSuccessful) {
                response.body()?.data.orEmpty().map { it.toUiProduct() }
            } else {
                Log.e("ProductRepository", "Best sellers gagal: ${response.code()}")
                emptyList()
            }
        } catch (e: Exception) {
            Log.e("ProductRepository", "Best sellers error: ${e.message}", e)
            emptyList()
        }
    }

    /**
     * Ambil satu produk langsung dari backend (dipakai saat membuka form edit
     * untuk produk yang belum ada di cache).
     */
    suspend fun fetchProductById(id: String): Product? {
        return try {
            val response = RetrofitClient.instance.getProduct(id)
            if (response.isSuccessful) response.body()?.data?.toUiProduct() else null
        } catch (e: Exception) {
            Log.e("ProductRepository", "Fetch product error: ${e.message}", e)
            null
        }
    }

    /** Cache kategori dari backend agar tidak request berulang. */
    private var cachedCategories: List<BackendCategoryDto> = emptyList()

    suspend fun fetchCategories(force: Boolean = false): List<BackendCategoryDto> {
        if (!force && cachedCategories.isNotEmpty()) return cachedCategories

        return try {
            val response = RetrofitClient.instance.getCategories(all = true, perPage = 100)
            if (response.isSuccessful) {
                cachedCategories = response.body()?.data?.data.orEmpty()
            }
            cachedCategories
        } catch (e: Exception) {
            Log.e("ProductRepository", "Fetch categories error: ${e.message}", e)
            cachedCategories
        }
    }

    /**
     * ID kategori backend untuk kategori yang dipilih di form produk.
     * Sebelumnya aplikasi mengirim id "1" (Makanan) untuk semua produk.
     */
    suspend fun categoryIdFor(category: ProductCategory): String {
        val categories = fetchCategories()
        val target = category.backendCategoryName()

        val matched = categories.firstOrNull { it.name.equals(target, ignoreCase = true) }
            ?: categories.firstOrNull { it.name.equals("Lainnya", ignoreCase = true) }
            ?: categories.firstOrNull()

        return matched?.id?.toString() ?: "1"
    }

    /**
     * Ubah body error Laravel menjadi pesan yang bisa ditampilkan ke user.
     */
    private fun parseErrorMessage(body: String?): String? {
        if (body.isNullOrBlank()) return null

        return try {
            val json = JSONObject(body)
            val errors = json.optJSONObject("errors")
            val firstError = errors?.keys()?.asSequence()?.firstOrNull()?.let { key ->
                errors.optJSONArray(key)?.optString(0)
            }

            firstError?.takeIf { it.isNotBlank() } ?: json.optString("message").takeIf { it.isNotBlank() }
        } catch (e: Exception) {
            null
        }
    }
}