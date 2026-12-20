package com.umar.warunggo.data.model

// Tambahkan import ini
import com.google.gson.annotations.SerializedName

data class UnitDto(
    val id: Int? = null,
    val name: String? = null,
    val symbol: String? = null,
    @SerializedName("is_decimal") val isDecimal: Boolean? = false
)

/**
 * Product data model - sesuai backend
 */
data class Product(
    val id: String,
    val name: String,
    val price: Double,           // Harga jual
    val costPrice: Double = 0.0, // Harga modal
    val stock: Double = 0.0,
    val minStock: Double = 10.0,      // Minimum stock untuk warning
    val category: ProductCategory,
    /** Nama kategori asli dari backend (agar filter = data server). */
    val categoryName: String = "",
    val unit: UnitDto? = null,
    val barcode: String? = null,
    val description: String = "",
    @SerializedName("image_url", alternate = ["image", "image_path", "imageUri"])
    val imageUri: String? = null,
    val sku: String? = null,
    val isActive: Boolean = true,
    val createdAt: Long = System.currentTimeMillis(),
    val updatedAt: Long = System.currentTimeMillis()
) {

    val unitSymbol: String
    get() = unit?.symbol ?: "pcs"

    // Cek apakah produk eceran curah (berdasarkan isDecimal dari DB atau simbol kg/g/l/ml)
    val isBulkUnit: Boolean
        get() = unit?.isDecimal == true ||
                unitSymbol.lowercase() in listOf("kg", "g", "gram", "l", "liter", "ml")

    // Format harga + satuan: "Rp 4.000 / botol"
    val formattedPriceWithUnit: String
        get() = "Rp ${"%,d".format(price.toLong()).replace(',', '.')} / $unitSymbol"

    /**
     * Get stock status based on current stock level
     */
    val stockStatus: StockStatus
        get() = when {
            stock <= 0 -> StockStatus.OUT_OF_STOCK
            stock <= minStock -> StockStatus.LOW_STOCK
            else -> StockStatus.AVAILABLE
        }

    val fullImageUrl: String?
        get() {
            // Perbaikan: Gunakan isNullOrEmpty() dan handle null safety dengan safe call
            if (imageUri.isNullOrEmpty()) return null

            // Jika sudah berupa URL lengkap
            if (imageUri.startsWith("http://") || imageUri.startsWith("https://")) {
                return imageUri
            }

            // Jika berupa path lokal HP
            if (imageUri.startsWith("file://") || imageUri.startsWith("content://")) {
                return imageUri
            }

            // Jika berupa path relatif dari Laravel
            val baseUrl = "https://unstagnating-rightward-tequila.ngrok-free.dev/storage/"
            val cleanPath = imageUri.removePrefix("/").removePrefix("storage/")
            return "$baseUrl$cleanPath"
        }

    /**
     * Check if stock is low
     */
    val isLowStock: Boolean get() = stock <= minStock

    /**
     * Calculate profit margin per item
     */
    val profitMargin: Double get() = price - costPrice

    /**
     * Calculate profit percentage
     */
    val profitPercentage: Double
        get() = if (costPrice > 0) ((price - costPrice) / costPrice) * 100 else 0.0

    /**
     * Get formatted price string in Rupiah
     */
    val formattedPrice: String
        get() = "Rp ${"%,d".format(price.toLong()).replace(",", ".")}"

    /**
     * Get formatted cost price string in Rupiah
     */
    val formattedCostPrice: String
        get() = "Rp ${"%,d".format(costPrice.toLong()).replace(",", ".")}"

    /**
     * Get formatted profit margin
     */
    val formattedProfitMargin: String
        get() = "Rp ${"%,d".format(profitMargin.toLong()).replace(",", ".")}"
} // Penutup class Product berada di sini

/**
 * Product category enum
 */
enum class ProductCategory(val displayName: String) {
    MAKANAN("Makanan"),
    MINUMAN("Minuman"),
    SEMBAKO("Sembako"),
    SNACK("Snack"),
    ROKOK("Rokok"),
    OBAT("Obat"),
    KEBERSIHAN("Kebersihan"),
    ELEKTRONIK("Elektronik"),
    ATK("ATK"),
    LAINNYA("Lainnya")
}

/**
 * Nama kategori pada tabel `categories` di backend.
 * Beberapa nama di aplikasi berbeda dengan nama di database.
 */
fun ProductCategory.backendCategoryName(): String = when (this) {
    ProductCategory.OBAT -> "Obat-obatan"
    ProductCategory.KEBERSIHAN -> "Toiletries"
    ProductCategory.ELEKTRONIK, ProductCategory.ATK -> "Lainnya"
    else -> displayName
}

/**
 * Stock status indicator
 */
enum class StockStatus {
    OUT_OF_STOCK,
    LOW_STOCK,
    AVAILABLE
}

/**
 * Product filter options
 */
data class ProductFilter(
    val searchQuery: String = "",
    val category: ProductCategory? = null,
    val showLowStockOnly: Boolean = false,
    val sortBy: ProductSortOption = ProductSortOption.NAME_ASC
)

/**
 * Product sort options
 */
enum class ProductSortOption(val displayName: String) {
    NAME_ASC("Nama (A-Z)"),
    NAME_DESC("Nama (Z-A)"),
    PRICE_ASC("Harga Terendah"),
    PRICE_DESC("Harga Tertinggi"),
    STOCK_ASC("Stok Terendah"),
    STOCK_DESC("Stok Tertinggi"),
    NEWEST("Terbaru"),
    OLDEST("Terlama")
}

/**
 * Product form data for validation
 */
data class ProductFormData(
    val name: String = "",
    val category: ProductCategory = ProductCategory.LAINNYA,
    val price: String = "",
    val costPrice: String = "",
    val stock: String = "",
    val minStock: String = "10",
    val barcode: String = "",
    val description: String = "",
    val imageUri: String? = null
) {
    val nameError: String? get() = if (name.isBlank()) "Nama produk wajib diisi" else null
    val priceError: String? get() = when {
        price.isBlank() -> "Harga jual wajib diisi"
        price.toDoubleOrNull() == null -> "Harga tidak valid"
        price.toDouble() <= 0 -> "Harga harus lebih dari 0"
        else -> null
    }
    val costPriceError: String? get() = when {
        costPrice.isNotBlank() && costPrice.toDoubleOrNull() == null -> "Harga modal tidak valid"
        costPrice.isNotBlank() && costPrice.toDouble() < 0 -> "Harga modal tidak boleh negatif"
        else -> null
    }
    val stockError: String? get() = when {
        stock.isBlank() -> "Stok wajib diisi"
        stock.toIntOrNull() == null -> "Stok tidak valid"
        stock.toInt() < 0 -> "Stok tidak boleh negatif"
        else -> null
    }
    val minStockError: String? get() = when {
        minStock.isNotBlank() && minStock.toIntOrNull() == null -> "Min stok tidak valid"
        minStock.isNotBlank() && minStock.toInt() < 0 -> "Min stok tidak boleh negatif"
        else -> null
    }

    val isValid: Boolean get() = nameError == null && priceError == null &&
            costPriceError == null && stockError == null && minStockError == null
}