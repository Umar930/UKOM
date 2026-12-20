package com.umar.warunggo.data.model

import com.google.gson.annotations.SerializedName

/**
 * Financial summary metrics for a specific period
 */
data class FinancialSummary(
    val totalRevenue: Double,
    val totalExpense: Double,
    val netProfit: Double,
    val totalTransactions: Int,
    val revenueChange: Double,
    val expenseChange: Double,
    val profitChange: Double,
    val transactionChange: Double
) {
    /**
     * Calculate profit margin percentage
     */
    val profitMargin: Double
        get() = if (totalRevenue > 0) (netProfit / totalRevenue) * 100 else 0.0
    
    /**
     * Format currency values
     */
    fun getFormattedRevenue(): String = formatCurrency(totalRevenue)
    fun getFormattedExpense(): String = formatCurrency(totalExpense)
    fun getFormattedProfit(): String = formatCurrency(netProfit)
    
    private fun formatCurrency(value: Double): String {
        return "Rp ${"%,.0f".format(value).replace(",", ".")}"
    }
}

/**
 * Chart data point for financial charts
 */
data class ChartDataPoint(
    val label: String, // Date or period label
    val revenue: Double,
    val expense: Double,
    val profit: Double
)

/**
 * Expense category breakdown data for reports
 * Note: Different from ExpenseCategory enum in Expense.kt - this is for report visualization
 */
data class ExpenseCategoryData(
    val id: String,
    val name: String,
    val amount: Double,
    val percentage: Double,
    val icon: String? = null
) {
    fun getFormattedAmount(): String {
        return "Rp ${"%,.0f".format(amount).replace(",", ".")}"
    }
}

/**
 * Best selling product data
 */
data class BestSellerProduct(
    val id: Int,

    @SerializedName("name")
    val name: String,

    @SerializedName("total_sold")
    val totalSold: Double,

    @SerializedName("price")
    val price: Double,

    @SerializedName("image_url")
    val imageUrl: String? = null,

    @SerializedName("category")
    val category: String,

    /** Total nilai penjualan produk ini (qty x harga saat transaksi). */
    @SerializedName("total_revenue")
    val totalRevenue: Double = 0.0,

    /** Satuan produk dari backend (mis. Kilogram/pcs). */
    @SerializedName("unit")
    val unit: String = "",

    /** Simbol satuan (mis. kg). */
    @SerializedName("unit_symbol")
    val unitSymbol: String = ""
) {
    /** Jumlah terjual dengan format desimal bila perlu (mis. 2,5 kg). */
    fun getFormattedSold(): String {
        return if (totalSold % 1.0 == 0.0) {
            "${totalSold.toLong()}"
        } else {
            "%,.2f".format(totalSold).replace('.', ',')
        }
    }

    /** Label satuan untuk ditampilkan di kartu (simbol lebih ringkas). */
    fun getUnitLabel(): String = unitSymbol.ifBlank { unit }
    /**
     * Omzet = total harga dari seluruh penjualan produk ini.
     * Jika backend belum mengirim total_revenue, pakai harga satuan sebagai fallback.
     */
    fun getFormattedRevenue(): String {
        val amount = if (totalRevenue > 0.0) totalRevenue else price
        return "Rp ${"%,.0f".format(amount).replace(",", ".")}"
    }
}

/**
 * Transaction item for history preview
 */
data class TransactionItem(
    val id: String,
    val invoiceId: String,
    val date: Long, // Timestamp
    val totalAmount: Double,
    val status: TransactionStatus,
    val customerName: String? = null,
    val itemCount: Int
) {
    fun getFormattedAmount(): String {
        return "Rp ${"%,.0f".format(totalAmount).replace(",", ".")}"
    }
    
    fun getFormattedDate(): String {
        val dateFormat = java.text.SimpleDateFormat("dd MMM yyyy, HH:mm", java.util.Locale("id", "ID"))
        return dateFormat.format(java.util.Date(date))
    }
}

/**
 * Transaction status enum
 */
enum class TransactionStatus {
    SUCCESS,
    PENDING,
    CANCELLED,
    REFUNDED
}

/**
 * Period selection type
 */
enum class ReportPeriod(val value: String) {
    TODAY("daily"),
    WEEKLY("weekly"),
    MONTHLY("monthly"),
    CUSTOM("custom")
}

/**
 * Chart type selection
 */
enum class ChartType {
    REVENUE,
    EXPENSE,
    PROFIT
}

/**
 * Date range for custom period
 */
data class DateRange(
    val startDate: Long,
    val endDate: Long
) {
    fun getFormattedRange(): String {
        val dateFormat = java.text.SimpleDateFormat("dd MMM yyyy", java.util.Locale("id", "ID"))
        val start = dateFormat.format(java.util.Date(startDate))
        val end = dateFormat.format(java.util.Date(endDate))
        return "$start - $end"
    }
}
