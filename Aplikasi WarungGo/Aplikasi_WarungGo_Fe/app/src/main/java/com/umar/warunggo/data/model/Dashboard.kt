package com.umar.warunggo.data.model

import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import com.google.gson.annotations.SerializedName
import com.umar.warunggo.data.api.PaymentMethodResponse


/**
 * Dashboard Summary Model - sesuai backend GET /dashboard/summary
 */
data class DashboardSummary(
    val todaySales: Double = 0.0,
    val todayExpense: Double = 0.0,
    val todayProfit: Double = 0.0,
    val todayTransactions: Int = 0,

    // Ringkasan bulan berjalan (dipakai dashboard & profil)
    val monthSales: Double = 0.0,
    val monthExpense: Double = 0.0,
    val monthProfit: Double = 0.0,
    val monthTransactions: Int = 0,
    val weeklyTrend: List<DailySales> = emptyList(),
    val lowStockProducts: List<Product> = emptyList(),

    @SerializedName("recent_transactions")
    val recentTransactions: List<TransactionSummary> = emptyList(),

    val unreadNotifications: Int = 0
) {
    fun getFormattedSales(): String = formatRupiah(todaySales)
    fun getFormattedExpense(): String = formatRupiah(todayExpense)
    fun getFormattedProfit(): String = formatRupiah(todayProfit)
    
    private fun formatRupiah(amount: Double): String {
        return "Rp ${"%,d".format(amount.toLong()).replace(',', '.')}"
    }
}

/**
 * Daily sales for chart
 */
data class DailySales(
    val date: String,
    val dayName: String,
    val sales: Double,
    val transactions: Int
) {
    fun getFormattedSales(): String = "Rp ${"%,d".format(sales.toLong()).replace(',', '.')}"
}

/**
 * Transaction summary for list display
 */
data class TransactionSummary(
    val id: String,
    val transactionNumber: String,
    val total: Double,
    @SerializedName("payment_method")
    val paymentMethod: PaymentMethodResponse? = null,
    val status: PaymentStatus,
    val itemCount: Int,
    val createdAt: Long,
    val cashierName: String? = null
) {
    fun getFormattedTotal(): String = "Rp ${"%,d".format(total.toLong()).replace(',', '.')}"
    
    fun getFormattedTime(): String {
        val sdf = SimpleDateFormat("HH:mm", Locale("id", "ID"))
        return sdf.format(Date(createdAt))
    }
    
    fun getFormattedDate(): String {
        val sdf = SimpleDateFormat("dd MMM yyyy", Locale("id", "ID"))
        return sdf.format(Date(createdAt))
    }
}
