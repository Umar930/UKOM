package com.umar.warunggo.ui.transaction

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import android.util.Log
import com.umar.warunggo.data.api.PaymentMethodResponse
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.api.parseBackendDate
import com.umar.warunggo.data.model.*
import com.umar.warunggo.data.repository.ProductRepository
import com.umar.warunggo.data.repository.TransactionRepository
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import java.util.*

/**
 * ViewModel for Transaction screen
 * Manages cart, calculations, and transaction submission
 */
class TransactionViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(TransactionUiState())
    val uiState: StateFlow<TransactionUiState> = _uiState.asStateFlow()

    private val _openCustomTabEvent = MutableStateFlow<String?>(null)
    val openCustomTabEvent: StateFlow<String?> = _openCustomTabEvent.asStateFlow()

    private var searchJob: Job? = null

    init {
        loadProducts()
        // Observe product changes from repository
        viewModelScope.launch {
            ProductRepository.products.collect { products ->
                _uiState.update { it.copy(allProducts = products) }
                applyFilters()
            }
        }
    }

    /**
     * Load products from repository
     */
    private fun loadProducts() {
        viewModelScope.launch {
            ProductRepository.fetchProducts()
        }
    }

    /**
     * Update search query with debouncing
     */
    fun updateSearchQuery(query: String) {
        _uiState.update { it.copy(searchQuery = query, isSearching = true) }

        searchJob?.cancel()
        searchJob = viewModelScope.launch {
            delay(300) // Debounce delay
            applyFilters()
            _uiState.update { it.copy(isSearching = false) }
        }
    }

    /**
     * Terapkan pencarian, filter kategori/satuan, dan urutan ke daftar produk.
     */
    private fun applyFilters() {
        val state = _uiState.value
        var list = if (state.isBestSellerMode) state.bestSellerProducts else state.allProducts

        if (state.searchQuery.isNotBlank()) {
            val query = state.searchQuery.trim()
            list = list.filter { product ->
                product.name.contains(query, ignoreCase = true) ||
                    product.sku?.contains(query, ignoreCase = true) == true ||
                    product.barcode?.contains(query, ignoreCase = true) == true ||
                    product.category.displayName.contains(query, ignoreCase = true)
            }
        }

        state.selectedCategory?.let { category ->
            list = list.filter { it.category == category }
        }

        state.selectedUnitId?.let { unitId ->
            list = list.filter { it.unit?.id == unitId }
        }

        list = when (state.sortOption) {
            // DEFAULT: ikuti urutan backend (saat mode favorit = urut paling sering dibeli)
            ProductSortOption.DEFAULT -> list
            ProductSortOption.NAME_ASC -> list.sortedBy { it.name.lowercase() }
            ProductSortOption.NAME_DESC -> list.sortedByDescending { it.name.lowercase() }
        }

        _uiState.update { it.copy(filteredProducts = list) }
    }

    /**
     * Buka panel filter (ikon filter di header halaman transaksi).
     */
    fun showFilterSheet() {
        _uiState.update { it.copy(showFilterSheet = true) }
    }

    fun hideFilterSheet() {
        _uiState.update { it.copy(showFilterSheet = false) }
    }

    /**
     * Pilih / batalkan filter kategori.
     */
    fun selectCategoryFilter(category: ProductCategory?) {
        _uiState.update {
            it.copy(selectedCategory = if (it.selectedCategory == category) null else category)
        }
        applyFilters()
    }

    /**
     * Pilih / batalkan filter satuan (unit) produk.
     */
    fun selectUnitFilter(unitId: Int?) {
        _uiState.update {
            it.copy(selectedUnitId = if (it.selectedUnitId == unitId) null else unitId)
        }
        applyFilters()
    }

    /**
     * Ubah urutan daftar produk (A-Z / Z-A).
     */
    fun selectSortOption(option: ProductSortOption) {
        _uiState.update { it.copy(sortOption = option) }
        applyFilters()
    }

    /**
     * Reset semua filter & urutan.
     */
    fun resetFilters() {
        _uiState.update {
            it.copy(
                selectedCategory = null,
                selectedUnitId = null,
                sortOption = ProductSortOption.DEFAULT
            )
        }
        applyFilters()
    }

    /**
     * Tombol Favorit: tampilkan produk terlaris (paling sering dibeli) dari backend.
     */
    fun toggleBestSellerMode() {
        val activating = !_uiState.value.isBestSellerMode
        _uiState.update { it.copy(isBestSellerMode = activating) }

        if (activating) {
            loadBestSellers()
        } else {
            applyFilters()
        }
    }

    /**
     * Ambil produk terlaris dari backend (berdasarkan jumlah terjual).
     */
    fun loadBestSellers() {
        if (_uiState.value.isBestSellerLoading) return

        viewModelScope.launch {
            _uiState.update { it.copy(isBestSellerLoading = true, errorMessage = null) }
            try {
                val bestSellers = ProductRepository.fetchBestSellers(limit = 20)
                _uiState.update {
                    it.copy(bestSellerProducts = bestSellers, isBestSellerLoading = false)
                }
                applyFilters()
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isBestSellerLoading = false,
                        errorMessage = e.message ?: "Gagal memuat produk terlaris"
                    )
                }
            }
        }
    }

    fun setCustomQuantity(product: Product, quantity: Double) {
        val currentCart = _uiState.value.cartItems.toMutableList()
        val existingIndex = currentCart.indexOfFirst { it.product.id == product.id }

        if (quantity <= 0.0) {
            if (existingIndex != -1) currentCart.removeAt(existingIndex)
        } else if (quantity <= product.stock) {
            if (existingIndex != -1) {
                currentCart[existingIndex] = currentCart[existingIndex].copy(quantity = quantity)
            } else {
                currentCart.add(CartItem(product = product, quantity = quantity))
            }
        } else {
            _uiState.update { it.copy(errorMessage = "Stok tidak mencukupi (Tersedia: ${product.stock} ${product.unitSymbol})") }
            return
        }

        _uiState.update { it.copy(cartItems = currentCart) }
        calculateTotals()
    }

    /**
     * Add product to cart
     */
    fun addToCart(product: Product) {
        val currentCart = _uiState.value.cartItems.toMutableList()

        val existingItem = currentCart.find { it.product.id == product.id }

        if (existingItem != null) {
            // Product already in cart, increase quantity
            if (existingItem.canIncreaseQuantity()) {
                val updatedItem = existingItem.copy(quantity = existingItem.quantity + 1)
                currentCart[currentCart.indexOf(existingItem)] = updatedItem
            }
        } else {
            // Add new product to cart
            if (product.stock > 0.0) {
                currentCart.add(CartItem(product = product, quantity = 1.0))
            }
        }

        _uiState.update { it.copy(cartItems = currentCart) }
        calculateTotals()
    }

    /**
     * Remove product from cart
     */
    fun removeFromCart(productId: String) {
        val updatedCart = _uiState.value.cartItems.filter { it.product.id != productId }
        _uiState.update { it.copy(cartItems = updatedCart) }
        calculateTotals()
    }

    /**
     * Increase quantity of cart item
     */
    fun increaseQuantity(productId: String) {
        val currentCart = _uiState.value.cartItems.toMutableList()
        val itemIndex = currentCart.indexOfFirst { it.product.id == productId }

        if (itemIndex != -1) {
            val item = currentCart[itemIndex]
            if (item.canIncreaseQuantity()) {
                currentCart[itemIndex] = item.copy(quantity = item.quantity + 1.0)
                _uiState.update { it.copy(cartItems = currentCart) }
                calculateTotals()
            }
        }
    }

    /**
     * Decrease quantity of cart item
     */
    fun decreaseQuantity(productId: String) {
        val currentCart = _uiState.value.cartItems.toMutableList()
        val itemIndex = currentCart.indexOfFirst { it.product.id == productId }

        if (itemIndex != -1) {
            val item = currentCart[itemIndex]
            if (item.quantity > 1.0) {
                currentCart[itemIndex] = item.copy(quantity = item.quantity - 1.0)
                _uiState.update { it.copy(cartItems = currentCart) }
                calculateTotals()
            } else {
                // Remove item if quantity becomes 0
                removeFromCart(productId)
            }
        }
    }

    /**
     * Calculate totals (subtotal, discount, tax, total)
     */
    private fun calculateTotals() {
        val subtotal = _uiState.value.cartItems.sumOf { it.getSubtotal() }

        val discount = if (_uiState.value.discountPercentage > 0) {
            subtotal * (_uiState.value.discountPercentage / 100.0)
        } else {
            _uiState.value.discount
        }

        val afterDiscount = subtotal - discount

        val tax = if (_uiState.value.isTaxEnabled) {
            if (_uiState.value.taxPercentage > 0) {
                afterDiscount * (_uiState.value.taxPercentage / 100.0)
            } else {
                _uiState.value.tax
            }
        } else {
            0.0
        }

        val total = afterDiscount + tax

        // Calculate change
        val paid = _uiState.value.paidAmount.toDoubleOrNull() ?: 0.0
        val change = if (paid >= total) paid - total else 0.0

        _uiState.update {
            it.copy(
                subtotal = subtotal,
                discount = discount,
                tax = tax,
                total = total,
                change = change
            )
        }
    }

    /**
     * Update discount
     */
    fun updateDiscount(amount: Double) {
        _uiState.update { it.copy(discount = amount, discountPercentage = 0.0) }
        calculateTotals()
    }

    /**
     * Update discount percentage
     */
    fun updateDiscountPercentage(percentage: Double) {
        _uiState.update { it.copy(discountPercentage = percentage, discount = 0.0) }
        calculateTotals()
    }

    /**
     * Toggle tax
     */
    fun toggleTax(enabled: Boolean) {
        _uiState.update { it.copy(isTaxEnabled = enabled) }
        calculateTotals()
    }

    /**
     * Update tax percentage
     */
    fun updateTaxPercentage(percentage: Double) {
        _uiState.update { it.copy(taxPercentage = percentage) }
        calculateTotals()
    }

/**
     * Select payment method
     */
    fun selectPaymentMethod(method: PaymentMethodEnum) {
        _uiState.update { it.copy(selectedPaymentMethodEnum = method) }

        // For CREDIT payment, set paid amount to 0
        if (method == PaymentMethodEnum.CREDIT) {
            updatePaidAmount("0")
        }
    }

    fun selectDirectPaymentMethod(method: String) {
        _uiState.update { it.copy(directPaymentMethod = method) }

        // Piutang/Kasbon: set jumlah bayar 0, QRIS: set exact amount
        if (method == "receivable") {
            updatePaidAmount("0")
        } else if (method == "qris") {
            setExactAmount()
        }
    }

    /**
     * Update paid amount
     */
    fun updatePaidAmount(amount: String) {
        // Only allow numbers
        val filtered = amount.filter { it.isDigit() }
        _uiState.update { it.copy(paidAmount = filtered) }
        calculateTotals()
    }

    /**
     * Quick set paid amount to exact total
     */
    fun setExactAmount() {
        val exactAmount = _uiState.value.total.toLong().toString()
        updatePaidAmount(exactAmount)
    }

    /**
     * Show payment method dialog
     */
    fun showPaymentMethodDialog() {
        _uiState.update { it.copy(showPaymentMethodDialog = true) }
    }

    /**
     * Hide payment method dialog
     */
    fun hidePaymentMethodDialog() {
        _uiState.update { it.copy(showPaymentMethodDialog = false) }
    }

    /**
     * Proses pembayaran langsung (Tunai / Piutang) ke backend Laravel
     */
    fun processDirectPayment() {
        if (!_uiState.value.canSubmitTransaction()) return

        viewModelScope.launch {
            _uiState.update { it.copy(isProcessing = true, errorMessage = null) }

            try {
                val directMethod = _uiState.value.directPaymentMethod
                val result = TransactionRepository.submitDirectTransaction(
                    paymentMethod = _uiState.value.directPaymentMethod,
                    items = _uiState.value.cartItems,
                    discount = _uiState.value.discount,
                    tax = _uiState.value.tax,
                    paidAmount = _uiState.value.paidAmount.toDoubleOrNull() ?: _uiState.value.total,
                    customerName = null
                )

                result.onSuccess { response ->
                    val backendData = response.data

                    val channelName = when (directMethod) {
                        "receivable" -> "Piutang / Kasbon"
                        "qris" -> "QRIS"
                        else -> "Tunai"
                    }

                    val methodEnum = when (directMethod) {
                        "receivable" -> PaymentMethodEnum.CREDIT
                        "qris" -> PaymentMethodEnum.QRIS
                        else -> PaymentMethodEnum.CASH
                    }

                    // Nama metode pembayaran yang benar diambil dari response backend
                    // (relasi payment_method), fallback ke label lokal.
                    val backendMethodName = parsePaymentMethodName(backendData?.paymentMethod)

                    val transaction = Transaction(
                        // Gunakan kode invoice asli dari backend agar struk identik dengan database
                        id = backendData?.invoiceCode?.takeIf { it.isNotBlank() }
                            ?: TransactionRepository.generateTransactionId(),
                        transactionDate = System.currentTimeMillis(),
                        items = _uiState.value.cartItems,
                        subtotal = _uiState.value.subtotal,
                        discount = _uiState.value.discount,
                        tax = _uiState.value.tax,
                        total = _uiState.value.total,
                        paymentMethodEnum = PaymentMethodResponse(
                            name = methodEnum.name,
                            displayName = methodEnum.displayName
                        ),
                        paymentChannelName = backendMethodName ?: channelName,
                        paidAmount = _uiState.value.paidAmount.toDoubleOrNull() ?: _uiState.value.total,
                        change = _uiState.value.change
                    )

                    _uiState.update {
                        it.copy(
                            isProcessing = false,
                            completedTransaction = transaction,
                            showReceiptDialog = true,
                            errorMessage = null
                        )
                    }

                }.onFailure { exception ->
                    _uiState.update {
                        it.copy(
                            isProcessing = false,
                            errorMessage = exception.message ?: "Gagal memproses transaksi"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isProcessing = false,
                        errorMessage = e.message ?: "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Proses pembayaran online (Midtrans) - buat Snap Token & buka WebView
     */
    fun processOnlinePayment() {
        if (_uiState.value.isCartEmpty()) return

        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }

            try {
                val result = TransactionRepository.createMidtransPayment(
                    items = _uiState.value.cartItems,
                    discount = _uiState.value.discount,
                    tax = _uiState.value.tax
                )

                result.onSuccess { response ->
                    val data = response.data
                    val url = data?.paymentUrl
                        ?: data?.snapUrl
                        ?: buildSnapUrl(data?.snapToken)

                    if (url != null) {
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                paymentUrl = url,
                                snapToken = data?.snapToken,
                                // Simpan kode invoice dari backend untuk struk setelah pembayaran
                                pendingInvoiceCode = data?.invoice,
                                showWebview = true,
                                isOnlinePayment = true
                            )
                        }
                    _openCustomTabEvent.value = url
                    } else {
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                errorMessage = "Tidak dapat memperoleh URL pembayaran"
                            )
                        }
                    }
                }.onFailure { exception ->
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = exception.message ?: "Gagal membuat pembayaran online"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = e.message ?: "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Build Midtrans Snap URL dari token jika payment_url tidak ada
     */
    private fun buildSnapUrl(token: String?): String? {
        if (token.isNullOrBlank()) return null
        return "https://app.sandbox.midtrans.com/snap/v2/vtweb/$token"
    }

    /**
     * Tutup WebView Midtrans setelah pembayaran selesai
     */
    fun closeWebview() {
        _uiState.update {
            it.copy(
                showWebview = false,
                paymentUrl = null,
                snapToken = null,
                isOnlinePayment = false
            )
        }
    }

    /**
     * Konfirmasi pembayaran online selesai - tampilkan struk.
     *
     * Data struk diambil ulang dari backend berdasarkan kode invoice yang dibuat
     * saat createMidtransPayment, sehingga kode invoice & nama metode pembayaran
     * yang tampil sama persis dengan yang tercatat pada transaksi sebelumnya.
     */
    fun confirmOnlinePaymentFinished(rawChannelOrType: String? = null, acquirer: String? = null) {
        val invoice = _uiState.value.pendingInvoiceCode?.takeIf { it.isNotBlank() }
        val currentMethod = _uiState.value.selectedPaymentMethodEnum

        val fallbackChannelName = if (!rawChannelOrType.isNullOrBlank()) {
            formatMidtransPaymentChannel(rawChannelOrType, acquirer)
        } else {
            when {
                _uiState.value.directPaymentMethod == "qris" -> "QRIS"
                currentMethod == PaymentMethodEnum.E_WALLET -> "E-Wallet"
                currentMethod == PaymentMethodEnum.TRANSFER -> "Transfer Bank"
                else -> currentMethod.displayName
            }
        }

        viewModelScope.launch {
            // Ambil data transaksi asli dari backend (jika kode invoice tersedia)
            var backendInvoice: String? = invoice
            var backendChannelName: String? = null
            var backendMethodCode: String? = null
            var backendPaidAmount: Double? = null
            var backendChange: Double? = null
            var backendTransactionDate: Long? = null

            if (invoice != null) {
                try {
                    val response = RetrofitClient.instance.getTransactionByInvoice(invoice)
                    if (response.isSuccessful) {
                        val json = com.google.gson.Gson().toJson(response.body()?.data)
                        val obj = org.json.JSONObject(json)

                        backendInvoice = obj.optString("invoice_code").takeIf { it.isNotBlank() }
                            ?: invoice

                        obj.optJSONObject("payment_method")?.let { method ->
                            backendChannelName = method.optString("method_name").takeIf { it.isNotBlank() }
                            backendMethodCode = method.optString("code").takeIf { it.isNotBlank() }
                        }

                        if (obj.has("paid_amount") && !obj.isNull("paid_amount")) {
                            backendPaidAmount = obj.optDouble("paid_amount")
                        }
                        if (obj.has("change_amount") && !obj.isNull("change_amount")) {
                            backendChange = obj.optDouble("change_amount")
                        }

                        val dateString = obj.optString("transaction_date").takeIf { it.isNotBlank() }
                        if (dateString != null) {
                            backendTransactionDate = parseBackendDate(dateString)
                        }
                    }
                } catch (e: Exception) {
                    Log.w("TransactionViewModel", "Gagal mengambil detail transaksi: ${e.message}")
                }
            }

            val resolvedMethodName = when (backendMethodCode?.lowercase()) {
                "qris" -> PaymentMethodEnum.QRIS
                "receivable" -> PaymentMethodEnum.CREDIT
                "cash" -> PaymentMethodEnum.CASH
                "transfer" -> PaymentMethodEnum.TRANSFER
                "ewallet", "e_wallet", "gopay", "shopeepay", "dana" -> PaymentMethodEnum.E_WALLET
                else -> currentMethod
            }

            val transaction = Transaction(
                // Kode invoice asli dari backend
                id = backendInvoice ?: TransactionRepository.generateTransactionId(),
                transactionDate = backendTransactionDate ?: System.currentTimeMillis(),
                items = _uiState.value.cartItems.toList(),
                subtotal = _uiState.value.subtotal,
                discount = _uiState.value.discount,
                tax = _uiState.value.tax,
                total = _uiState.value.total,
                paymentMethodEnum = PaymentMethodResponse(
                    name = resolvedMethodName.name,
                    displayName = resolvedMethodName.displayName,
                    methodName = resolvedMethodName.displayName
                ),
                paymentChannelName = backendChannelName ?: fallbackChannelName,
                paidAmount = backendPaidAmount ?: _uiState.value.total,
                change = backendChange ?: 0.0
            )

            _uiState.update {
                it.copy(
                    showWebview = false,
                    paymentUrl = null,
                    snapToken = null,
                    pendingInvoiceCode = null,
                    isOnlinePayment = false,
                    completedTransaction = transaction,
                    showReceiptDialog = true,
                    cartItems = emptyList()
                )
            }
            calculateTotals()
        }
    }

    /**
     * Reset transaction after successful submission
     */
    fun resetTransaction() {
        _uiState.update {
            TransactionUiState(
                allProducts = it.allProducts,
                filteredProducts = it.allProducts,
                storeName = it.storeName
            )
        }
    }

    /**
     * Hide receipt dialog
     */
    fun hideReceiptDialog() {
        _uiState.update { it.copy(showReceiptDialog = false) }
    }

    fun clearCustomTabEvent() {
        _openCustomTabEvent.value = null
    }

    /**
     * Clear error message
     */
    fun clearError() {
        _uiState.update { it.copy(errorMessage = null) }
    }
}

// Tambahkan di paling bawah file TransactionViewModel.kt (di luar class)

/**
 * Ambil nama metode pembayaran dari response backend.
 * Backend dapat mengirim objek relasi ({"id":..,"method_name":"Tunai"}) atau string biasa.
 */
fun parsePaymentMethodName(value: Any?): String? {
    return when (value) {
        null -> null
        is String -> value.takeIf { it.isNotBlank() }
        is Map<*, *> -> listOf("display_name", "method_name", "name", "code")
            .firstNotNullOfOrNull { key ->
                (value[key] as? String)?.takeIf { it.isNotBlank() }
            }
        else -> null
    }
}

/**
 * Konversi nama payment_type / acquirer / bank dari Midtrans ke nama yang ramah pengguna di Struk
 */
fun formatMidtransPaymentChannel(paymentType: String?, acquirerOrBank: String? = null): String {
    val type = paymentType?.lowercase() ?: ""
    val acq = acquirerOrBank?.lowercase() ?: ""

    return when {
        acq.contains("gopay") || type.contains("gopay") -> "GoPay"
        acq.contains("shopeepay") || type.contains("shopeepay") -> "ShopeePay"
        acq.contains("dana") || type.contains("dana") -> "DANA"
        type.contains("qris") -> if (acq.isNotBlank()) "QRIS (${acq.uppercase()})" else "QRIS"

        type.contains("bank_transfer") || type.contains("echannel") -> {
            when {
                acq.contains("bni") -> "Transfer Bank (BNI)"
                acq.contains("bca") -> "Transfer Bank (BCA)"
                acq.contains("bri") -> "Transfer Bank (BRI)"
                acq.contains("mandiri") -> "Transfer Bank (Mandiri)"
                acq.contains("permata") -> "Transfer Bank (Permata)"
                acq.isNotBlank() -> "Transfer Bank (${acq.uppercase()})"
                else -> "Transfer Bank"
            }
        }

        type.contains("cstore") -> "Indomaret / Alfamart"
        else -> paymentType?.replace("_", " ")?.replaceFirstChar { it.uppercase() } ?: "Midtrans"
    }
}
