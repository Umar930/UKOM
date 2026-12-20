package com.umar.warunggo.data.model

import com.google.gson.annotations.SerializedName
import com.umar.warunggo.data.api.PaymentMethodResponse

/**
 * Transaction data models
 */

/**
 * Cart item model
 */
data class CartItem(
    val product: Product,
    val quantity: Double
) {
    fun getSubtotal(): Double = product.price * quantity

    fun getFormattedQuantity(): String {
        return if (quantity % 1.0 == 0.0) {
            quantity.toInt().toString()
        } else {
            quantity.toBigDecimal().stripTrailingZeros().toPlainString()
        }
    }

    fun getFormattedSubtotal(): String =
        "Rp ${"%,d".format(getSubtotal().toLong()).replace(',', '.')}"
    
    fun canIncreaseQuantity(): Boolean = quantity + 1.0 <= product.stock

    fun getFormattedQuantityWithUnit(): String = "${getFormattedQuantity()} ${product.unitSymbol}"
    
    fun getFormattedPrice(): String = product.formattedPrice
}

/**
 * Payment method enum
 */
enum class PaymentMethodEnum(val displayName: String) {
    CASH("Tunai"),
    QRIS("QRIS"),
    TRANSFER("Transfer Bank"),
    DEBIT_CARD("Kartu Debit"),
    CREDIT_CARD("Kartu Kredit"),
    E_WALLET("E-Wallet"),
    CREDIT("Hutang")
}

/**
 * E-Wallet provider enum
 */
enum class EWalletProvider(val displayName: String) {
    GOPAY("GoPay"),
    OVO("OVO"),
    DANA("DANA"),
    SHOPEEPAY("ShopeePay"),
    LINKAJA("LinkAja")
}

/**
 * Bank provider enum
 */
enum class BankProvider(val displayName: String, val accountNumber: String) {
    BCA("BCA", "1234567890"),
    MANDIRI("Mandiri", "9876543210"),
    BRI("BRI", "5555666677"),
    BNI("BNI", "8888999900")
}

/**
 * Payment status enum
 */
enum class PaymentStatus {
    PENDING,
    SUCCESS,
    FAILED,
    CANCELLED
}

data class PaymentMethod(
    @SerializedName("id")
    val id: Int? = null,
    @SerializedName("method_name")
    val method_name: String? = null,
    @SerializedName("code")
    val code: String? = null,
    @SerializedName("icon_url")
    val icon_url: String? = null
)

/**
 * Transaction model
 */
data class Transaction(
    val id: String,
    val transactionDate: Long,
    val items: List<CartItem>,
    val subtotal: Double,
    val discount: Double = 0.0,
    val tax: Double = 0.0,
    val total: Double,

    @SerializedName("payment_method")
    val paymentMethodEnum: PaymentMethodResponse?,

    val paymentChannelName: String? = null,

    val paidAmount: Double,
    val change: Double,
    val customerName: String? = null,
    val notes: String? = null
) {
    fun getFormattedSubtotal(): String = "Rp ${"%,d".format(subtotal.toLong()).replace(',', '.')}"
    fun getFormattedDiscount(): String = "Rp ${"%,d".format(discount.toLong()).replace(',', '.')}"
    fun getFormattedTax(): String = "Rp ${"%,d".format(tax.toLong()).replace(',', '.')}"
    fun getFormattedTotal(): String = "Rp ${"%,d".format(total.toLong()).replace(',', '.')}"
    fun getFormattedPaidAmount(): String = "Rp ${"%,d".format(paidAmount.toLong()).replace(',', '.')}"
    fun getFormattedChange(): String = "Rp ${"%,d".format(change.toLong()).replace(',', '.')}"
    
    fun getFormattedDate(): String {
        val sdf = java.text.SimpleDateFormat("dd MMM yyyy, HH:mm", java.util.Locale("id", "ID"))
        return sdf.format(java.util.Date(transactionDate))
    }
}
