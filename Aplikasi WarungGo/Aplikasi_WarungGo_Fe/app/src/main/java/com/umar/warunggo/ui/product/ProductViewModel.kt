package com.umar.warunggo.ui.product

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.StockStatus
import com.umar.warunggo.data.model.UnitDto
import com.umar.warunggo.data.repository.ProductRepository
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import java.util.UUID
import android.content.Context
import android.net.Uri
import android.util.Log
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody


class ProductViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(ProductUiState())
    val uiState: StateFlow<ProductUiState> = _uiState.asStateFlow()

    private val _formState = MutableStateFlow(ProductFormState())
    val formState: StateFlow<ProductFormState> = _formState.asStateFlow()

    init {
        loadProducts()
        viewModelScope.launch {
            ProductRepository.products.collect { products ->
                _uiState.update {
                    it.copy(
                        products = products,
                        isLoading = false
                    )
                }
                applyFiltersAndSort()
            }
        }
    }

    private fun loadProducts() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            // Fetch live data directly from repo
            ProductRepository.fetchProducts()
            applyFiltersAndSort()
        }
    }

    fun onSearchQueryChange(query: String) {
        _uiState.update { it.copy(searchQuery = query) }
        applyFiltersAndSort()
    }

    fun clearSearch() {
        _uiState.update { it.copy(searchQuery = "") }
        applyFiltersAndSort()
    }

    fun showFilterSheet() { _uiState.update { it.copy(showFilterSheet = true) } }
    fun hideFilterSheet() { _uiState.update { it.copy(showFilterSheet = false) } }

    fun filterByCategory(categoryName: String?) {
        _uiState.update { it.copy(selectedCategoryName = categoryName) }
        applyFiltersAndSort()
    }

    fun filterByStockStatus(status: StockStatus?) {
        _uiState.update { it.copy(selectedStockStatus = status) }
        applyFiltersAndSort()
    }

    fun changeSortOption(option: SortOption) {
        _uiState.update { it.copy(sortOption = option) }
        applyFiltersAndSort()
    }

    private fun applyFiltersAndSort() {
        val currentState = _uiState.value
        var filtered = currentState.products

        if (currentState.searchQuery.isNotBlank()) {
            filtered = filtered.filter {
                it.name.contains(currentState.searchQuery, ignoreCase = true)
            }
        }

        // Filter memakai nama kategori dari backend supaya kategori buatan server
        // ikut muncul dan tidak semuanya jatuh ke "Lainnya".
        currentState.selectedCategoryName?.let { categoryName ->
            filtered = filtered.filter {
                it.categoryName.equals(categoryName, ignoreCase = true)
            }
        }

        currentState.selectedStockStatus?.let { status ->
            filtered = filtered.filter { it.stockStatus == status }
        }

        filtered = when (currentState.sortOption) {
            SortOption.NAME_ASC -> filtered.sortedBy { it.name }
            SortOption.NAME_DESC -> filtered.sortedByDescending { it.name }
            SortOption.PRICE_LOW_HIGH -> filtered.sortedBy { it.price }
            SortOption.PRICE_HIGH_LOW -> filtered.sortedByDescending { it.price }
            SortOption.STOCK_HIGH_LOW -> filtered.sortedByDescending { it.stock }
            SortOption.STOCK_LOW_HIGH -> filtered.sortedBy { it.stock }
        }

        _uiState.update { it.copy(filteredProducts = filtered) }
    }

    fun showDeleteDialog(product: Product) {
        _uiState.update { it.copy(showDeleteDialog = true, productToDelete = product) }
    }

    fun hideDeleteDialog() {
        _uiState.update { it.copy(showDeleteDialog = false, productToDelete = null) }
    }

    fun deleteProduct() {
        val productToDelete = _uiState.value.productToDelete ?: return
        viewModelScope.launch {
            ProductRepository.deleteProduct(productToDelete.id)
            _uiState.update { it.copy(showDeleteDialog = false, productToDelete = null) }
            ProductRepository.fetchProducts()
        }
    }

    fun quickAddStock(productId: String, amount: Int = 10) {
        viewModelScope.launch {
            val product = ProductRepository.getProductById(productId)
            if (product != null) {
                ProductRepository.updateProduct(
                    id = product.id,
                    name = product.name,
                    price = product.price,
                    costPrice = product.costPrice,
                    stock = product.stock + amount,
                    categoryId = "1",
                    unitId = product.unit?.id.toString(),
                    imagePart = null
                )
                ProductRepository.fetchProducts()
            }
        }
    }

    // Load Unit Produk

    fun loadUnits(preselectedUnitId: Int? = null, preselectedSymbol: String? = null) {
        viewModelScope.launch {
            val units = ProductRepository.fetchUnits()
            val matchedUnit = when {
                preselectedUnitId != null -> units.find { it.id == preselectedUnitId }
                !preselectedSymbol.isNullOrBlank() -> units.find { it.symbol.equals(preselectedSymbol, true) }
                else -> _formState.value.selectedUnit ?: units.firstOrNull()
            }
            _formState.update {
                it.copy(
                    availableUnits = units,
                    selectedUnit = matchedUnit
                )
            }
        }
    }

    // ================== FORM MANAGEMENT ==================

    fun loadProductForEdit(productId: String) {
        viewModelScope.launch {
            // Cari di cache dulu, kalau tidak ada ambil langsung dari backend
            // agar form edit tidak pernah kosong.
            val product = _uiState.value.products.find { it.id == productId }
                ?: ProductRepository.getProductById(productId)
                ?: ProductRepository.fetchProductById(productId)
                ?: run {
                    _formState.update {
                        it.copy(errorMessage = "Produk tidak ditemukan atau bukan milik warung Anda")
                    }
                    return@launch
                }

            val formattedStock = if (product.stock % 1.0 == 0.0) {
                product.stock.toInt().toString()
            } else {
                product.stock.toBigDecimal().stripTrailingZeros().toPlainString()
            }

            _formState.update {
                ProductFormState(
                    id = product.id,
                    name = product.name,
                    price = product.price.toLong().toString(),
                    stock = formattedStock,
                    category = product.category,
                    availableUnits = it.availableUnits,
                    selectedUnit = it.availableUnits.find { u -> u.symbol.equals(product.unitSymbol, true) },
                    description = product.description,
                    imageUri = product.fullImageUrl ?: product.imageUri,
                    sku = product.sku ?: ""
                )
            }
            loadUnits(preselectedSymbol = product.unitSymbol)
        }
    }

    fun resetForm() {
        val currentUnits = _formState.value.availableUnits
        _formState.value = ProductFormState(
            availableUnits = currentUnits,
            selectedUnit = currentUnits.firstOrNull()
        )
        if (currentUnits.isEmpty()) loadUnits()
    }

    fun updateName(name: String) {
        _formState.update { it.copy(name = name) }
        validateName()
    }

    fun updatePrice(price: String) {
        val numericPrice = price.replace("[^0-9]".toRegex(), "")
        _formState.update { it.copy(price = numericPrice) }
        validatePrice()
    }

    fun updateStock(stock: String) {
        // Izinkan angka serta tanda titik/koma untuk stok curah (misal 12.5 kg)
        val cleaned = stock.replace(',', '.').filter { it.isDigit() || it == '.' }
        _formState.update { it.copy(stock = cleaned) }
        validateStock()
    }

    fun updateCategory(category: ProductCategory) {
        _formState.update { it.copy(category = category, showCategoryDropdown = false) }
    }

    fun toggleUnitDropdown(expanded: Boolean) {
        _formState.update { it.copy(showUnitDropdown = expanded) }
    }

    fun updateUnit(unit: UnitDto) {
        _formState.update { it.copy(selectedUnit = unit, showUnitDropdown = false) }
    }

    fun updateDescription(description: String) {
        if (description.length <= 500) {
            _formState.update { it.copy(description = description) }
        }
    }

    fun updateSku(sku: String) { _formState.update { it.copy(sku = sku) } }
    fun clearFormError() { _formState.update { it.copy(errorMessage = null) } }

    fun updateImageUri(uri: String?) { _formState.update { it.copy(imageUri = uri, showImagePicker = false) } }
    fun showImagePicker() { _formState.update { it.copy(showImagePicker = true) } }
    fun hideImagePicker() { _formState.update { it.copy(showImagePicker = false) } }
    fun toggleCategoryDropdown(expanded: Boolean) { _formState.update { it.copy(showCategoryDropdown = expanded) } }

    private fun validateName() {
        val name = _formState.value.name
        val error = when {
            name.isBlank() -> "Nama produk harus diisi"
            name.length < 3 -> "Nama produk minimal 3 karakter"
            else -> null
        }
        _formState.update { it.copy(nameError = error) }
    }

    private fun validatePrice() {
        val price = _formState.value.numericPrice
        val error = when {
            _formState.value.price.isBlank() -> "Harga harus diisi"
            price == null || price <= 0 -> "Harga harus lebih dari 0"
            else -> null
        }
        _formState.update { it.copy(priceError = error) }
    }

    private fun validateStock() {
        val stock = _formState.value.numericStock
        val error = when {
            _formState.value.stock.isBlank() -> "Stok harus diisi"
            stock == null || stock < 0 -> "Stok tidak boleh negatif"
            else -> null
        }
        _formState.update { it.copy(stockError = error) }
    }

    // Ubah fungsi saveProduct agar menerima Context
    fun saveProduct(context: Context, onSuccess: () -> Unit) {
        validateName()
        validatePrice()
        validateStock()

        if (!_formState.value.isValid) return

        viewModelScope.launch {
            _formState.update { it.copy(isSaving = true, errorMessage = null) }

            val currentForm = _formState.value

            // 1. Siapkan ImagePart jika ada gambar baru (URI lokal)
            val imagePart = currentForm.imageUri?.let { uriString ->
                if (uriString.startsWith("content://") || uriString.startsWith("file://")) {
                    prepareImagePart(context, Uri.parse(uriString))
                } else {
                    null // Jika sudah berupa URL (http), jangan kirim sebagai file baru
                }
            }

            val selectedUnitId = currentForm.selectedUnit?.id?.toString()

            // 2. Kategori harus memakai ID asli dari backend (bukan hardcode "1").
            val categoryId = ProductRepository.categoryIdFor(currentForm.category)

            val result = if (currentForm.id != null) {
                ProductRepository.updateProduct(
                    id = currentForm.id,
                    name = currentForm.name,
                    price = currentForm.numericPrice ?: 0.0,
                    costPrice = 0.0,
                    stock = currentForm.numericStock ?: 0.0,
                    categoryId = categoryId,
                    unitId = selectedUnitId,
                    imagePart = imagePart
                )
            } else {
                ProductRepository.addProduct(
                    name = currentForm.name,
                    price = currentForm.numericPrice ?: 0.0,
                    costPrice = 0.0,
                    stock = currentForm.numericStock ?: 0.0,
                    categoryId = categoryId,
                    unitId = selectedUnitId,
                    imagePart = imagePart
                )
            }

            result.onSuccess {
                // Segarkan daftar produk lalu baru kembali ke halaman produk.
                ProductRepository.fetchProducts()
                _formState.update { it.copy(isSaving = false, errorMessage = null) }
                onSuccess()
            }.onFailure { error ->
                _formState.update {
                    it.copy(
                        isSaving = false,
                        errorMessage = error.message ?: "Gagal menyimpan produk"
                    )
                }
            }
        }
    }

    // Fungsi helper untuk mengubah URI menjadi MultipartBody.Part
    private fun prepareImagePart(context: Context, imageUri: Uri): MultipartBody.Part? {
        return try {
            val inputStream = context.contentResolver.openInputStream(imageUri)
            val bytes = inputStream?.readBytes() ?: return null
            val requestFile = bytes.toRequestBody("image/*".toMediaTypeOrNull())
            MultipartBody.Part.createFormData("image", "product_image.jpg", requestFile)
        } catch (e: Exception) {
            Log.e("ProductViewModel", "Error preparing image: ${e.message}")
            null
        }
    }
}
