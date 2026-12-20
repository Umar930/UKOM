package com.umar.warunggo.data.api

import com.umar.warunggo.data.model.*

/**
 * Mock Data untuk development
 */
object MockData {
    
    val products = listOf(
        Product(
            id = "1",
            name = "Indomie Goreng",
            price = 3500.0,
            costPrice = 3000.0,
            stock = 150.0,
            minStock = 20.0,
            category = ProductCategory.MAKANAN,
            barcode = "8801234567890"
        ),
        Product(
            id = "2",
            name = "Aqua 600ml",
            price = 4000.0,
            costPrice = 3200.0,
            stock = 80.0,
            minStock = 15.0,
            category = ProductCategory.MINUMAN,
            barcode = "8801234567891"
        ),
        Product(
            id = "3",
            name = "Beras 5kg",
            price = 65000.0,
            costPrice = 58000.0,
            stock = 25.0,
            minStock = 10.0,
            category = ProductCategory.SEMBAKO
        ),
        Product(
            id = "4",
            name = "Minyak Goreng 1L",
            price = 18000.0,
            costPrice = 15500.0,
            stock = 8.0,
            minStock = 10.0,
            category = ProductCategory.SEMBAKO
        ),
        Product(
            id = "5",
            name = "Chitato Original",
            price = 10000.0,
            costPrice = 8500.0,
            stock = 45.0,
            minStock = 15.0,
            category = ProductCategory.SNACK,
            barcode = "8801234567892"
        ),
        Product(
            id = "6",
            name = "Teh Pucuk 350ml",
            price = 4500.0,
            costPrice = 3800.0,
            stock = 5.0,
            minStock = 20.0,
            category = ProductCategory.MINUMAN,
            barcode = "8801234567893"
        ),
        Product(
            id = "7",
            name = "Gudang Garam Surya",
            price = 25000.0,
            costPrice = 22000.0,
            stock = 30.0,
            minStock = 10.0,
            category = ProductCategory.ROKOK
        ),
        Product(
            id = "8",
            name = "Sabun Lifebuoy",
            price = 5000.0,
            costPrice = 4200.0,
            stock = 40.0,
            minStock = 15.0,
            category = ProductCategory.KEBERSIHAN
        ),
        Product(
            id = "9",
            name = "Rinso Sachet",
            price = 2000.0,
            costPrice = 1600.0,
            stock = 100.0,
            minStock = 30.0,
            category = ProductCategory.KEBERSIHAN
        ),
        Product(
            id = "10",
            name = "Pulpen Standard",
            price = 3000.0,
            costPrice = 2000.0,
            stock = 50.0,
            minStock = 20.0,
            category = ProductCategory.ATK
        )
    )
    
    val recentTransactions = listOf(
        TransactionSummary(
            id = "TRX001",
            transactionNumber = "TRX-2026022501",
            total = 125000.0,
            paymentMethod = PaymentMethodResponse(displayName = "Tunai", name = "CASH"),
            status = PaymentStatus.SUCCESS,
            itemCount = 5,
            createdAt = System.currentTimeMillis() - 1800000,
            cashierName = "Kasir 1"
        ),
        TransactionSummary(
            id = "TRX002",
            transactionNumber = "TRX-2026022502",
            total = 45000.0,
            paymentMethod = PaymentMethodResponse(displayName = "Qris", name = "QRIS"),
            status = PaymentStatus.SUCCESS,
            itemCount = 3,
            createdAt = System.currentTimeMillis() - 3600000,
            cashierName = "Kasir 1"
        ),
        TransactionSummary(
            id = "TRX003",
            transactionNumber = "TRX-2026022503",
            total = 250000.0,
            paymentMethod = PaymentMethodResponse(displayName = "E_Wallet", name = "E_WALLET"),
            status = PaymentStatus.SUCCESS,
            itemCount = 8,
            createdAt = System.currentTimeMillis() - 7200000,
            cashierName = "Kasir 2"
        ),
        TransactionSummary(
            id = "TRX004",
            transactionNumber = "TRX-2026022504",
            total = 18500.0,
            paymentMethod = PaymentMethodResponse(displayName = "Tunai", name = "CASH"),
            status = PaymentStatus.SUCCESS,
            itemCount = 2,
            createdAt = System.currentTimeMillis() - 10800000,
            cashierName = "Kasir 1"
        ),
        TransactionSummary(
            id = "TRX005",
            transactionNumber = "TRX-2026022505",
            total = 75000.0,
            paymentMethod = PaymentMethodResponse(displayName = "Transfer", name = "TRANSFER"),
            status = PaymentStatus.SUCCESS,
            itemCount = 4,
            createdAt = System.currentTimeMillis() - 14400000,
            cashierName = "Kasir 2"
        )
    )
    
    val dashboardSummary = DashboardSummary(
        todaySales = 2350000.0,
        todayExpense = 450000.0,
        todayProfit = 1900000.0,
        todayTransactions = 45,
        weeklyTrend = listOf(
            DailySales("2026-02-19", "Kam", 1850000.0, 38),
            DailySales("2026-02-20", "Jum", 2150000.0, 42),
            DailySales("2026-02-21", "Sab", 2800000.0, 55),
            DailySales("2026-02-22", "Min", 3100000.0, 62),
            DailySales("2026-02-23", "Sen", 1950000.0, 40),
            DailySales("2026-02-24", "Sel", 2100000.0, 43),
            DailySales("2026-02-25", "Rab", 2350000.0, 45)
        ),
        lowStockProducts = products.filter { it.isLowStock },
        recentTransactions = recentTransactions,
        unreadNotifications = 3
    )
    
    val expenses = listOf(
        Expense(
            id = 1,
            title = "Beli Plastik Kresek",
            amount = "1 pack",
            totalPrice = 50000.0,
            notes = "Ukuran sedang 1 pack",
            date = System.currentTimeMillis() - 86400000,
            category = ExpenseCategory.SUPPLIES
        ),
        Expense(
            id = 2,
            title = "Bayar Listrik",
            amount = "1 bulan",
            totalPrice = 350000.0,
            notes = "Tagihan bulan Februari",
            date = System.currentTimeMillis() - 172800000,
            category = ExpenseCategory.UTILITY
        ),
        Expense(
            id = 3,
            title = "Gaji Karyawan",
            amount = "1 orang",
            totalPrice = 2500000.0,
            notes = "Gaji bulan Februari - Kasir 1",
            date = System.currentTimeMillis() - 259200000,
            category = ExpenseCategory.SALARY
        ),
        Expense(
            id = 4,
            title = "Service AC",
            amount = "1 unit",
            totalPrice = 150000.0,
            notes = "Cuci AC",
            date = System.currentTimeMillis() - 345600000,
            category = ExpenseCategory.MAINTENANCE
        )
    )
    
    val notifications = listOf(
        Notification(
            id = 1,
            title = "Stok Menipis",
            message = "Minyak Goreng 1L tersisa 8 unit (di bawah minimum)",
            type = NotificationType.LOW_STOCK,
            isRead = false,
            createdAt = System.currentTimeMillis() - 1800000
        ),
        Notification(
            id = 2,
            title = "Stok Menipis",
            message = "Teh Pucuk 350ml tersisa 5 unit (di bawah minimum)",
            type = NotificationType.LOW_STOCK,
            isRead = false,
            createdAt = System.currentTimeMillis() - 3600000
        ),
        Notification(
            id = 3,
            title = "Transaksi Berhasil",
            message = "Transaksi TRX-2026022501 sebesar Rp 125.000 berhasil",
            type = NotificationType.TRANSACTION,
            isRead = false,
            createdAt = System.currentTimeMillis() - 1800000
        ),
        Notification(
            id = 4,
            title = "Laporan Harian",
            message = "Laporan penjualan tanggal 24 Februari sudah siap",
            type = NotificationType.REPORT,
            isRead = true,
            createdAt = System.currentTimeMillis() - 86400000
        )
    )
}
