package com.umar.warunggo.ui.dashboard

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.tooling.preview.Preview
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.data.model.DashboardSummary
import com.umar.warunggo.ui.components.ReceiptDialog
import com.umar.warunggo.ui.components.cards.*
import com.umar.warunggo.ui.components.charts.MiniSalesChart
import com.umar.warunggo.ui.components.header.PageHeader
import com.umar.warunggo.ui.components.header.NotificationIndicators
import com.umar.warunggo.ui.components.lists.*
import com.umar.warunggo.ui.transaction.history.toReceiptTransaction
import com.umar.warunggo.ui.notification.NotificationViewModel
import com.umar.warunggo.ui.theme.*

/**
 * Dashboard Screen - Modern Dark Mode
 * Halaman utama dengan ringkasan bisnis, grafik tren, aksi cepat,
 * transaksi terakhir, dan peringatan stok menipis
 */
@Composable
fun DashboardScreen(
    viewModel: DashboardViewModel = viewModel(),
    notificationViewModel: NotificationViewModel = viewModel(),
    onNavigateToTransaction: () -> Unit = {},
    onNavigateToProduct: () -> Unit = {},
    onNavigateToReport: () -> Unit = {},
    onNavigateToProfile: () -> Unit = {},
    onNotificationClick: () -> Unit = {},
    onNavigateToTransactionHistory: () -> Unit = {},
    onNavigateToEditProduct: (String) -> Unit = {},
    modifier: Modifier = Modifier
) {
    val dashboardState by viewModel.uiState.collectAsStateWithLifecycle()
    val notificationState by notificationViewModel.uiState.collectAsStateWithLifecycle()
    val dashboardData = dashboardState.summary?.toDashboardData() ?: emptyDashboardData(
        dashboardState.userName,
        dashboardState.storeName
    )
    
    Column(
        modifier = modifier.fillMaxSize()
    ) {
        // Header Global dengan tanggal real-time
        PageHeader(
            pageName = "Dashboard",
            onNotificationClick = onNotificationClick,
            onProfileClick = onNavigateToProfile,
            notificationBadgeCount = notificationState.unreadCount,
            notificationIndicators = NotificationIndicators(
                hasLowStockAlert = notificationState.hasLowStockAlert,
                hasTransactionAlert = notificationState.hasTransactionAlert
            ),
            profileImageUrl = null
        )
        
        // Content dengan scroll
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(bottom = 80.dp), // Space for bottom nav
            verticalArrangement = Arrangement.spacedBy(20.dp)
        ) {
            // 1. RINGKASAN HARI INI - 4 KPI Cards
            item {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp)
                        .padding(top = 16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Text(text = "Ringkasan Bulan Ini", fontSize = 18.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onBackground)
                    
                    // Grid 2x2
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Column(
                            modifier = Modifier.weight(1f),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            SummaryKpiCard(title = "Penjualan", value = dashboardData.totalSales, changePercent = null, icon = Icons.Filled.TrendingUp, iconColor = SuccessGreen, modifier = Modifier.fillMaxWidth())
                            
                            SummaryKpiCard(title = "Laba Bersih", value = dashboardData.netProfit, changePercent = null, icon = Icons.Filled.Savings, iconColor = InfoBlue, modifier = Modifier.fillMaxWidth())
                        }
                        
                        Column(
                            modifier = Modifier.weight(1f),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            SummaryKpiCard(title = "Pengeluaran", value = dashboardData.totalExpenses, changePercent = null, icon = Icons.Filled.Receipt, iconColor = DangerRed, modifier = Modifier.fillMaxWidth())
                            
                            CountCard(title = "Transaksi", count = dashboardData.transactionCount, icon = Icons.Filled.ShoppingCart, iconColor = PrimaryBlue, modifier = Modifier.fillMaxWidth())
                        }
                    }
                }
            }
            
            // 2. GRAFIK MINI PENJUALAN - 7 Hari Terakhir
            item {
                MiniSalesChart(data = dashboardData.salesTrendData, labels = dashboardData.salesTrendLabels, modifier = Modifier.padding(horizontal = 16.dp))
            }
            
            // 3. AKSI CEPAT - Quick Actions
            item {
                val isOwner = dashboardState.userRole.equals("owner", ignoreCase = true)

                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Text(
                        text = "Aksi Cepat",
                        fontSize = 18.sp,
                        fontWeight = FontWeight.Bold,
                        color = MaterialTheme.colorScheme.onBackground
                    )
                    
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        if (isOwner) {
                            // Role OWNER: Aksi Cepat Tambah Produk & Lihat Ringkasan Laporan
                            ActionCard(
                                title = "Tambah Produk",
                                icon = Icons.Filled.Inventory,
                                iconColor = SuccessGreen,
                                onClick = onNavigateToProduct,
                                modifier = Modifier.weight(1f)
                            )

                            ActionCard(
                                title = "Ringkasan Laporan",
                                icon = Icons.Filled.Assessment,
                                iconColor = PrimaryBlue,
                                onClick = onNavigateToReport,
                                modifier = Modifier.weight(1f)
                            )
                        } else {
                            // Role KASIR: Aksi Cepat Tambah Produk, Tambah Transaksi, & scan barcode
                            ActionCard(
                                title = "Tambah Transaksi",
                                icon = Icons.Filled.Add,
                                iconColor = PrimaryBlue,
                                onClick = onNavigateToTransaction,
                                modifier = Modifier.weight(1f)
                            )

                            ActionCard(
                                title = "Tambah Produk",
                                icon = Icons.Filled.Inventory,
                                iconColor = SuccessGreen,
                                onClick = onNavigateToProduct,
                                modifier = Modifier.weight(1f)
                            )

                            ActionCard(
                                title = "Scan Barcode",
                                icon = Icons.Filled.QrCodeScanner,
                                iconColor = WarningYellow,
                                onClick = { /* TODO: Open camera scanner */ },
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }
                }
            }
            
            // 4. TRANSAKSI TERAKHIR
            item {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    SectionHeader(
                        title = "Transaksi Terakhir",
                        actionText = "Lihat Semua",
                        onActionClick = onNavigateToTransactionHistory
                    )

                    if (dashboardState.recentTransactions.isEmpty()) {
                        Text(
                            text = "Belum ada transaksi",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f),
                            modifier = Modifier.padding(vertical = 8.dp)
                        )
                    } else {
                        // Tampilan sama seperti halaman Riwayat Transaksi, 3 transaksi terakhir
                        Column(
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            dashboardState.recentTransactions.take(3).forEach { transaction ->
                                TransactionHistoryItemCard(
                                    transaction = transaction,
                                    onClick = {
                                        transaction.id?.let { id ->
                                            viewModel.loadTransactionDetail(id.toString())
                                        }
                                    }
                                )
                            }
                        }
                    }
                }
            }
            
            // 5. STOK MENIPIS - Warning Section
            if (dashboardData.lowStockItems.isNotEmpty()) {
                item {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        // Warning Header Card
                        Card(
                            shape = RoundedCornerShape(12.dp),
                            colors = CardDefaults.cardColors(
                                containerColor = WarningYellow.copy(alpha = 0.15f)
                            )
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(12.dp),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Text(
                                    text = "⚠️ Stok Menipis",
                                    fontSize = 16.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = WarningYellow
                                )
                                
                                TextButton(onClick = onNavigateToProduct) {
                                    Text(
                                        text = "Lihat Semua Stok",
                                        fontSize = 13.sp,
                                        color = WarningYellow
                                    )
                                }
                            }
                        }
                        
                        // Low Stock Items
                        Column(
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            dashboardData.lowStockItems.take(3).forEach { item ->
                                LowStockItem(
                                    productName = item.productName,
                                    currentStock = item.currentStock,
                                    minStock = item.minStock,
                                    onRestockClick = { onNavigateToEditProduct(item.productId) }
                                )
                            }
                        }
                    }
                }
            }
        }
    }

    // Dialog struk untuk transaksi terakhir di dashboard
    if (dashboardState.showReceipt && dashboardState.selectedTransaction != null) {
        ReceiptDialog(
            transaction = dashboardState.selectedTransaction!!.toReceiptTransaction(),
            // Pakai nama warung dari transaksi, fallback ke warung di session.
            storeName = com.umar.warunggo.utils.StoreNameResolver.resolve(
                dashboardState.selectedTransaction?.store
            ),
            onDismiss = { viewModel.hideReceipt() },
            onPrint = {},
            onShare = {},
            onNewTransaction = { viewModel.hideReceipt() }
        )
    }
}

// =====================================================
// DATA MODELS
// =====================================================

data class DashboardData(
    val totalSales: Long,
    val salesChangePercent: Double,
    val totalExpenses: Long,
    val expenseChangePercent: Double,
    val netProfit: Long,
    val transactionCount: Int,
    val salesTrendData: List<Long>,
    val salesTrendLabels: List<String>,
    val recentTransactions: List<RecentTransactionData>,
    val lowStockItems: List<LowStockData>
)

data class RecentTransactionData(
    val productName: String,
    val quantity: Int,
    val totalPrice: Long,
    val paymentMethod: String,
    val timestamp: Long
)

data class LowStockData(
    val productId: String,
    val productName: String,
    val currentStock: Double,
    val minStock: Double
)

private fun default7DayLabels(): List<String> {
    val calendar = java.util.Calendar.getInstance()
    val sdf = java.text.SimpleDateFormat("EEE", java.util.Locale("id", "ID"))
    val labels = mutableListOf<String>()
    calendar.add(java.util.Calendar.DAY_OF_YEAR, -6)
    repeat(7) {
        labels.add(sdf.format(calendar.time))
        calendar.add(java.util.Calendar.DAY_OF_YEAR, 1)
    }
    return labels
}

private fun DashboardSummary.toDashboardData(): DashboardData {
    val transactions = recentTransactions.map { transaction ->
        RecentTransactionData(
            productName = transaction.transactionNumber,
            quantity = transaction.itemCount,
            totalPrice = transaction.total.toLong(),
            paymentMethod = transaction.paymentMethod?.displayName
                ?: transaction.paymentMethod?.name
                ?: "Tunai",
            timestamp = transaction.createdAt
        )
    }

    val lowStockItems = lowStockProducts.take(3).map { product ->
        LowStockData(
            productId = product.id,
            productName = product.name,
            currentStock = product.stock,
            minStock = product.minStock
        )
    }

    val trendData: List<Long>
    val trendLabels: List<String>

    if (weeklyTrend.size >= 2) {
        trendData = weeklyTrend.takeLast(7).map { it.sales.toLong() }
        trendLabels = weeklyTrend.takeLast(7).map {
            it.dayName.ifBlank { it.date.takeLast(5) }
        }
    } else {
        trendLabels = default7DayLabels()
        val baseList = MutableList(7) { 0L }
        // Masukkan penjualan hari ini pada titik hari ke-7 (terakhir)
        baseList[6] = todaySales.toLong()
        trendData = baseList
    }

    return DashboardData(
        totalSales = monthSales.toLong(),
        salesChangePercent = 0.0,
        totalExpenses = monthExpense.toLong(),
        expenseChangePercent = 0.0,
        netProfit = monthProfit.toLong(),
        transactionCount = monthTransactions,
        salesTrendData = trendData,
        salesTrendLabels = trendLabels,
        recentTransactions = transactions,
        lowStockItems = lowStockItems
    )
}

private fun emptyDashboardData(userName: String, storeName: String): DashboardData {
    return DashboardData(
        totalSales = 0L,
        salesChangePercent = 0.0,
        totalExpenses = 0L,
        expenseChangePercent = 0.0,
        netProfit = 0L,
        transactionCount = 0,
        salesTrendData = List(7) { 0L },
        salesTrendLabels = default7DayLabels(),
        recentTransactions = emptyList(),
        lowStockItems = emptyList()
    )
}
                                                                                                                                       
// =====================================================
// PREVIEW
// =====================================================

@Preview(showBackground = true, showSystemUi = true, backgroundColor = 0xFF121212)
@Composable
private fun DashboardScreenPreview() {
    WarungGoTheme {
        DashboardScreen()
    }
}
