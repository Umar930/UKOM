package com.umar.warunggo.data.api

import com.google.gson.annotations.SerializedName
import com.umar.warunggo.data.model.DashboardSummary
import com.umar.warunggo.data.model.DailySales
import com.umar.warunggo.data.model.BestSellerProduct
import com.umar.warunggo.data.model.Notification
import com.umar.warunggo.data.model.NotificationType
import com.umar.warunggo.data.model.PaymentMethodEnum
import com.umar.warunggo.data.model.PaymentStatus
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.TransactionItem
import com.umar.warunggo.data.model.TransactionStatus
import com.umar.warunggo.data.model.TransactionSummary
import com.umar.warunggo.data.model.UnitDto

/**
 * Generic API wrapper from Laravel responses.
 */
data class ApiResponse<T>(
    val success: Boolean = false,
    val message: String = "",
    val data: T? = null
)


data class ProfileResponse(
    @SerializedName("status")
    val status: String?,
    @SerializedName("message")
    val message: String?,
    @SerializedName("data")
    val data: ProfileDataResponse?
)

// Data Wrapper di dalam field "data"
data class ProfileDataResponse(
    @SerializedName("user")
    val user: UserDto? // Menyelesaikan error 'user'
)

/**
 * DTO Request Ubah Password
 */
data class ChangePasswordRequest(
    @SerializedName("current_password") val currentPassword: String,
    @SerializedName("password") val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String
)

// DTO untuk objek User dari API
data class UserDto(
    @SerializedName("id")
    val id: Int,
    @SerializedName("name")
    val name: String?,
    @SerializedName("email")
    val email: String?,
    @SerializedName("phone")
    val phone: String?,
    @SerializedName("role")
    val role: String?,
    @SerializedName("profile_photo")
    val profilePhoto: String?, // Menyelesaikan error 'profilePhoto'
    @SerializedName("profile_photo_url")
    val profilePhotoUrl: String? // Menyelesaikan error 'profilePhotoUrl'
)
/**
 * Generic paginated payload from Laravel paginator.
 */
data class PaginatedResponse<T>(
    @SerializedName("current_page") val currentPage: Int = 1,
    val data: List<T> = emptyList(),
    @SerializedName("first_page_url") val firstPageUrl: String? = null,
    @SerializedName("from") val from: Int? = null,
    @SerializedName("last_page") val lastPage: Int = 1,
    @SerializedName("last_page_url") val lastPageUrl: String? = null,
    val links: List<Any> = emptyList(),
    @SerializedName("next_page_url") val nextPageUrl: String? = null,
    val path: String? = null,
    @SerializedName("per_page") val perPage: Int = 0,
    @SerializedName("prev_page_url") val prevPageUrl: String? = null,
    @SerializedName("to") val to: Int? = null,
    val total: Int = 0
)

data class BackendCategoryDto(
    val id: Int? = null,
    val name: String? = null
)

data class BackendProductDto(
    val id: Int,
    val name: String,
    val barcode: String? = null,
    val price: Double = 0.0,
    @SerializedName("cost_price") val costPrice: Double = 0.0,
    val stock: Double = 0.0,
    @SerializedName("min_stock") val minStock: Double = 0.0,
    val image: String? = null,
    val description: String? = null,
    val category: BackendCategoryDto? = null,
    @SerializedName("unit") val unit: UnitDto? = null,
    @SerializedName("created_at") val createdAt: String? = null,
    @SerializedName("updated_at") val updatedAt: String? = null
) {
    fun toUiProduct(): Product {
        return Product(
            id = id.toString(),
            name = name,
            price = price,
            costPrice = costPrice,
            stock = stock,
            minStock = if (minStock > 0.0) minStock else 10.0,
            category = resolveProductCategory(category?.name),
            categoryName = category?.name.orEmpty(),
            unit = unit,
            barcode = barcode,
            description = description ?: "",
            imageUri = image,
            sku = barcode,
            isActive = true
        )
    }
}

private fun resolveProductCategory(categoryName: String?): ProductCategory {
    return when (categoryName?.trim()?.lowercase()) {
        "makanan" -> ProductCategory.MAKANAN
        "minuman" -> ProductCategory.MINUMAN
        "snack" -> ProductCategory.SNACK
        "rokok" -> ProductCategory.ROKOK
        "toiletries", "kebersihan" -> ProductCategory.KEBERSIHAN
        "sembako" -> ProductCategory.SEMBAKO
        "frozen food", "frozen_food" -> ProductCategory.MAKANAN
        "obat-obatan", "obat", "obatan" -> ProductCategory.OBAT
        "lainnya" -> ProductCategory.LAINNYA
        else -> ProductCategory.LAINNYA
    }
}

/**
 * Backend dashboard summary payload.
 */
data class BackendDashboardSummaryDto(
    @SerializedName("today_sales") val todaySales: Double = 0.0,
    @SerializedName("today_transactions") val todayTransactions: Int = 0,
    @SerializedName("today_expenses") val todayExpenses: Double = 0.0,
    @SerializedName("today_profit") val todayProfit: Double = 0.0,
    @SerializedName("month_sales") val monthSales: Double = 0.0,
    @SerializedName("month_transactions") val monthTransactions: Int = 0,
    @SerializedName("month_expenses") val monthExpenses: Double = 0.0,
    @SerializedName("month_profit") val monthProfit: Double = 0.0,
    @SerializedName("low_stock_count") val lowStockCount: Int = 0,
    @SerializedName("recent_transactions") val recentTransactions: List<BackendRecentTransactionDto> = emptyList(),
    @SerializedName("best_selling_products") val bestSellingProducts: List<BackendBestSellerProductDto> = emptyList(),
    @SerializedName("weekly_trend") val weeklyTrend: List<BackendWeeklyTrendDto> = emptyList(),
    @SerializedName("weekly_total_sales") val weeklyTotalSales: Double = 0.0
) {
    fun toDashboardSummary(lowStockProducts: List<Product>): DashboardSummary {
        return DashboardSummary(
            todaySales = todaySales,
            todayExpense = todayExpenses,
            todayProfit = todayProfit,
            todayTransactions = todayTransactions,
            monthSales = if (monthSales != 0.0) monthSales else todaySales,
            monthExpense = if (monthExpenses != 0.0) monthExpenses else todayExpenses,
            monthProfit = if (monthProfit != 0.0) monthProfit else todayProfit,
            monthTransactions = if (monthTransactions != 0) monthTransactions else todayTransactions,
            weeklyTrend = weeklyTrend.map { it.toDailySales() },
            lowStockProducts = lowStockProducts,
            recentTransactions = recentTransactions.map { it.toTransactionSummary() },
            unreadNotifications = 0
        )
    }
}

/**
 * Satu titik data tren penjualan harian dari backend.
 */
data class BackendWeeklyTrendDto(
    @SerializedName("date") val date: String? = null,
    @SerializedName("day_name") val dayName: String? = null,
    @SerializedName("sales") val sales: Double = 0.0,
    @SerializedName("transactions") val transactions: Int = 0
) {
    fun toDailySales(): DailySales {
        return DailySales(
            date = date ?: "",
            dayName = dayName?.takeIf { it.isNotBlank() }
                ?: (date?.takeLast(5) ?: ""),
            sales = sales,
            transactions = transactions
        )
    }
}

data class BackendTransactionDetailDto(
    @SerializedName("product_id") val productId: Int? = null,
    @SerializedName("product_name") val productName: String? = null,
    val qty: Double = 0.0,
    val price: Double = 0.0,
    @SerializedName("subtotal") val subtotal: Double = 0.0,
    val product: BackendProductDto? = null
)

data class BackendRecentTransactionDto(
    val id: Int? = null,
    @SerializedName("invoice_code") val invoiceCode: String? = null,
    @SerializedName("transaction_date") val transactionDate: String? = null,
    @SerializedName("total_price") val totalPrice: Double = 0.0,
    @SerializedName("payment_method") val paymentMethod: PaymentMethodResponse? = null,
    @SerializedName("payment_status") val paymentStatus: String? = null,
    val user: BackendMiniUserDto? = null,
    // Warung pemilik transaksi (dipakai sebagai nama pada struk).
    val store: com.umar.warunggo.data.model.StoreInfo? = null,
    @SerializedName("details_count") val detailsCount: Int = 0,
    @SerializedName("details") val details: List<BackendTransactionDetailDto> = emptyList()
) {
    fun toTransactionSummary(): TransactionSummary {
        return TransactionSummary(
            id = id?.toString() ?: invoiceCode ?: "",
            transactionNumber = invoiceCode ?: "-",
            total = totalPrice,
            paymentMethod = paymentMethod,
            status = resolvePaymentStatus(paymentStatus),
            itemCount = detailsCount,
            createdAt = parseBackendDate(transactionDate),
            cashierName = user?.name
        )
    }
}



data class BackendMiniUserDto(
    val id: Int? = null,
    val name: String? = null
)

fun BackendRecentTransactionDto.toTransactionItem(): TransactionItem {
    return TransactionItem(
        id = id?.toString() ?: invoiceCode.orEmpty(),
        invoiceId = invoiceCode.orEmpty(),
        date = parseBackendDate(transactionDate),
        totalAmount = totalPrice,
        status = when (paymentStatus?.trim()?.uppercase()) {
            "PENDING" -> TransactionStatus.PENDING
            "CANCELLED", "CANCELED" -> TransactionStatus.CANCELLED
            "REFUNDED" -> TransactionStatus.REFUNDED
            else -> TransactionStatus.SUCCESS
        },
        customerName = user?.name,
        itemCount = detailsCount
    )
}

/**
 * Backend sales report payload.
 */
data class BackendSalesReportDto(
    @SerializedName("period") val period: String? = null,
    @SerializedName("start_date") val startDate: String? = null,
    @SerializedName("end_date") val endDate: String? = null,
    @SerializedName("total_sales") val totalSales: Double = 0.0,
    @SerializedName("total_transactions") val totalTransactions: Int = 0,
    @SerializedName("average_transaction") val averageTransaction: Double = 0.0,
    @SerializedName("sales_by_payment_method") val salesByPaymentMethod: List<BackendSalesPaymentMethodDto> = emptyList(),
    @SerializedName("daily_breakdown") val dailyBreakdown: List<BackendDailyBreakdownDto> = emptyList()
)

data class BackendSalesPaymentMethodDto(
    @SerializedName("payment_method_id") val paymentMethodId: Int? = null,
    val total: Double = 0.0,
    val count: Int = 0,
    val paymentMethod: BackendMiniPaymentMethodDto? = null
)

data class PaymentMethodResponse(
    val id: Int? = null,
    val name: String? = null,
    @SerializedName("display_name") val displayName: String? = null,
    @SerializedName("method_name") val methodName: String? = null
)

data class BackendMiniPaymentMethodDto(
    val id: Int? = null,
    val name: String? = null
)

data class BackendDailyBreakdownDto(
    val date: String,
    val total: Double = 0.0,
    val count: Int = 0
)

/**
 * Backend expense report payload.
 */
data class BackendExpenseReportDto(
    @SerializedName("period") val period: String? = null,
    @SerializedName("start_date") val startDate: String? = null,
    @SerializedName("end_date") val endDate: String? = null,
    @SerializedName("total_expenses") val totalExpenses: Double = 0.0,
    @SerializedName("expense_count") val expenseCount: Int = 0,
    val expenses: List<BackendExpenseItemDto> = emptyList(),
    @SerializedName("daily_breakdown") val dailyBreakdown: List<BackendDailyBreakdownDto> = emptyList()
)

data class BackendExpenseItemDto(
    val id: Int? = null,
    val title: String? = null,
    // Jumlah barang (mis. "2 dus"), opsional.
    val amount: String? = null,
    // Total harga pengeluaran.
    @SerializedName("total_price") val totalPrice: Double = 0.0,
    val note: String? = null,
    @SerializedName("expense_date") val expenseDate: String? = null
)

/**
 * Backend profit report payload.
 */
data class BackendProfitReportDto(
    @SerializedName("period") val period: String? = null,
    @SerializedName("start_date") val startDate: String? = null,
    @SerializedName("end_date") val endDate: String? = null,
    @SerializedName("total_sales") val totalSales: Double = 0.0,
    @SerializedName("cost_of_goods_sold") val costOfGoodsSold: Double = 0.0,
    @SerializedName("gross_profit") val grossProfit: Double = 0.0,
    @SerializedName("total_expenses") val totalExpenses: Double = 0.0,
    @SerializedName("net_profit") val netProfit: Double = 0.0,
    @SerializedName("profit_margin") val profitMargin: Double = 0.0
)

fun BackendProfitReportDto.toFinancialSummary(totalTransactions: Int): com.umar.warunggo.data.model.FinancialSummary {
    return com.umar.warunggo.data.model.FinancialSummary(
        totalRevenue = totalSales,
        totalExpense = totalExpenses,
        netProfit = netProfit,
        totalTransactions = totalTransactions,
        revenueChange = 0.0,
        expenseChange = 0.0,
        profitChange = 0.0,
        transactionChange = 0.0
    )
}

fun BackendSalesReportDto.toChartData(): List<com.umar.warunggo.data.model.ChartDataPoint> {
    return dailyBreakdown.map { item ->
        com.umar.warunggo.data.model.ChartDataPoint(
            label = item.date,
            revenue = item.total,
            expense = 0.0,
            profit = item.total
        )
    }
}

fun BackendExpenseReportDto.toExpenseCategories(): List<com.umar.warunggo.data.model.ExpenseCategoryData> {
    val grouped = expenses.groupBy { it.title?.trim().orEmpty().ifBlank { "Lainnya" } }
    val total = expenses.sumOf { it.totalPrice }

    return grouped.entries.mapIndexed { index, entry ->
        val amount = entry.value.sumOf { it.totalPrice }
        val percent = if (total > 0) (amount / total) * 100 else 0.0
        com.umar.warunggo.data.model.ExpenseCategoryData(
            id = (index + 1).toString(),
            name = entry.key,
            amount = amount,
            percentage = percent,
            icon = null
        )
    }
}

fun BackendProfitReportDto.toBestSellerFallback(): List<com.umar.warunggo.data.model.BestSellerProduct> = emptyList()

data class BackendNotificationDto(
    val id: Int? = null,
    val type: String? = null,
    val title: String? = null,
    val message: String? = null,
    @SerializedName("is_read") val isRead: Boolean = false,
    @SerializedName("created_at") val createdAt: String? = null,
    val data: Map<String, Any>? = null
) {
    fun toNotification(): Notification {
        return Notification(
            id = id ?: 0,
            title = title.orEmpty().ifBlank { "Notifikasi" },
            message = message.orEmpty(),
            type = resolveNotificationType(type),
            isRead = isRead,
            createdAt = parseBackendDate(createdAt),
            data = data,
            rawType = type
        )
    }
}

private fun resolveNotificationType(value: String?): NotificationType {
    return when (value?.trim()?.lowercase()) {
        "product_alert", "low_stock", "stock_alert" -> NotificationType.LOW_STOCK
        "new_order" -> NotificationType.NEW_ORDER
        "transaction", "transaction_alert" -> NotificationType.TRANSACTION
        "user_alert" -> NotificationType.USER
        "expense" -> NotificationType.EXPENSE
        "report" -> NotificationType.REPORT
        "system" -> NotificationType.SYSTEM
        else -> NotificationType.OTHER
    }
}

private fun resolvePaymentMethod(value: String?): PaymentMethodEnum {
    return when (value?.trim()?.uppercase()) {
        "QRIS" -> PaymentMethodEnum.QRIS
        "TRANSFER", "TRANSFER BANK" -> PaymentMethodEnum.TRANSFER
        "DEBIT", "DEBIT CARD", "KARTU DEBIT" -> PaymentMethodEnum.DEBIT_CARD
        "CREDIT", "KREDIT", "HUTANG" -> PaymentMethodEnum.CREDIT
        "E-WALLET", "EWALLET", "E_WALLET" -> PaymentMethodEnum.E_WALLET
        else -> PaymentMethodEnum.CASH
    }
}

private fun resolvePaymentStatus(value: String?): PaymentStatus {
    return when (value?.trim()?.uppercase()) {
        "SUCCESS", "PAID", "LUNAS" -> PaymentStatus.SUCCESS
        "PENDING" -> PaymentStatus.PENDING
        "CANCELLED", "CANCELED" -> PaymentStatus.CANCELLED
        else -> PaymentStatus.SUCCESS
    }
}

fun parseBackendDate(value: String?): Long {
    if (value.isNullOrBlank()) return System.currentTimeMillis()

    val patterns = listOf(
        "yyyy-MM-dd HH:mm:ss",
        "yyyy-MM-dd'T'HH:mm:ss.SSSSSS'Z'",
        "yyyy-MM-dd'T'HH:mm:ss.SSS'Z'",
        "yyyy-MM-dd'T'HH:mm:ss'Z'",
        "yyyy-MM-dd"
    )

    for (pattern in patterns) {
        try {
            val formatter = java.text.SimpleDateFormat(pattern, java.util.Locale.US)
            formatter.timeZone = java.util.TimeZone.getTimeZone("UTC")
            return formatter.parse(value)?.time ?: continue
        } catch (_: Exception) {
            // Try next pattern
        }
    }

    return System.currentTimeMillis()
}
