package com.umar.warunggo.ui.transaction

import com.umar.warunggo.data.model.CartItem
import com.umar.warunggo.data.model.PaymentMethodEnum
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.Transaction
import com.google.gson.annotations.SerializedName


/**
 * UI state for Transaction screen
 */
/**
 * Opsi urutan daftar produk di halaman transaksi.
 */
enum class ProductSortOption(val label: String) {
    DEFAULT("Sesuai data"),
    NAME_ASC("Nama A - Z"),
    NAME_DESC("Nama Z - A")
}

/**
 * Opsi satuan (unit) produk untuk filter.
 */
data class UnitFilterOption(
    val id: Int,
    val label: String
)

/**
 * UI state for Transaction screen
 */
data class TransactionUiState(
    // Product list
    val allProducts: List<Product> = emptyList(),
    val filteredProducts: List<Product> = emptyList(),

    // Search
    val searchQuery: String = "",
    val isSearching: Boolean = false,

    // Filter & urutan
    val selectedCategory: ProductCategory? = null,
    val selectedUnitId: Int? = null,
    val sortOption: ProductSortOption = ProductSortOption.DEFAULT,
    val showFilterSheet: Boolean = false,

    // Favorit / produk terlaris (dari backend)
    val isBestSellerMode: Boolean = false,
    val bestSellerProducts: List<Product> = emptyList(),
    val isBestSellerLoading: Boolean = false,
    
    // Cart
    val cartItems: List<CartItem> = emptyList(),
    
    // Calculations
    val subtotal: Double = 0.0,
    val discount: Double = 0.0,
    val discountPercentage: Double = 0.0,
    val tax: Double = 0.0,
    val taxPercentage: Double = 0.0,
    val isTaxEnabled: Boolean = false,
    val total: Double = 0.0,
    
    // Payment
    val selectedPaymentMethodEnum: PaymentMethodEnum = PaymentMethodEnum.CASH,
    val directPaymentMethod: String = "cash", // "cash", "receivable", or "qris"
    val paidAmount: String = "",
    val change: Double = 0.0,
    
    // Transaction
    val isProcessing: Boolean = false,
    val isLoading: Boolean = false,
    val completedTransaction: Transaction? = null,
    val errorMessage: String? = null,
    
// Midtrans / Online payment
    val paymentUrl: String? = null,
    val snapToken: String? = null,
    val showWebview: Boolean = false,
    val isOnlinePayment: Boolean = false,
    
    // Dialog states
    val showReceiptDialog: Boolean = false,
    val showPaymentMethodDialog: Boolean = false,

    // Invoice dari backend untuk pembayaran online yang sedang menunggu
    val pendingInvoiceCode: String? = null,
    
    // Store info
    @SerializedName("store_name")
    val storeName: String? = null,
) {
    fun getFormattedSubtotal(): String = "Rp ${"%,d".format(subtotal.toLong()).replace(',', '.')}"
    fun getFormattedDiscount(): String = "Rp ${"%,d".format(discount.toLong()).replace(',', '.')}"
    fun getFormattedTax(): String = "Rp ${"%,d".format(tax.toLong()).replace(',', '.')}"
    fun getFormattedTotal(): String = "Rp ${"%,d".format(total.toLong()).replace(',', '.')}"
    fun getFormattedChange(): String = "Rp ${"%,d".format(change.toLong()).replace(',', '.')}"
    
    fun isCartEmpty(): Boolean = cartItems.isEmpty()

    /**
     * Apakah ada filter aktif (kategori / satuan / urutan selain default).
     */
    fun hasActiveFilter(): Boolean =
        selectedCategory != null ||
            selectedUnitId != null ||
            sortOption != ProductSortOption.DEFAULT

    /**
     * Daftar kategori yang tersedia dari produk backend (unik, urut nama).
     */
    fun getCategoryOptions(): List<ProductCategory> =
        allProducts.map { it.category }.distinct().sortedBy { it.displayName }

    /**
     * Daftar satuan yang tersedia dari produk backend (unik, urut nama).
     */
    fun getUnitOptions(): List<UnitFilterOption> =
        allProducts
            .mapNotNull { it.unit }
            .filter { (it.id ?: 0) > 0 }
            .distinctBy { it.id }
            .map { UnitFilterOption(id = it.id ?: 0, label = it.symbol ?: it.name.orEmpty()) }
            .sortedBy { it.label }
    
    fun canSubmitTransaction(): Boolean {
        if (isCartEmpty()) return false
        if (isProcessing) return false
        if (isLoading) return false
        
        val paid = paidAmount.toDoubleOrNull() ?: 0.0
        return when (directPaymentMethod) {
            "receivable" -> true // Piutang allows payment later
            "qris" -> true // QRIS / Online payment processed via Midtrans
            else -> paid >= total
        }
    }
    
    fun getTotalItemCount(): Double = cartItems.sumOf { it.quantity }
}
