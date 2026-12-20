package com.umar.warunggo.navigation

import com.umar.warunggo.data.model.UserRole

/**
 * Sealed class untuk mendefinisikan semua route navigasi
 * Memudahkan type-safe navigation di aplikasi
 */
sealed class Screen(val route: String) {
    // Splash
    object Splash : Screen("splash")
    
    // Auth
    object Login : Screen("login")
    object Register : Screen("register")

    object OtpVerification : Screen("otp_screen/{email}") {
        fun createRoute(email: String) = "otp_screen/$email"
    }
    
    // Main (dengan Bottom Navigation) - 5 Menu Utama
    object Dashboard : Screen("dashboard")
    object TransactionList : Screen("transaction") // POS/Kasir
    object ProductList : Screen("product")
    object Report : Screen("report")
    object Account : Screen("account") // Akun (Profile)
    
    // Product
    object AddProduct : Screen("product/add")
    object EditProduct : Screen("product/edit/{productId}") {
        fun createRoute(id: String) = "product/edit/$id"
    }
    object ProductDetail : Screen("product/detail/{productId}") {
        fun createRoute(id: String) = "product/detail/$id"
    }
    
    // Transaction
    object TransactionCreate : Screen("transaction/create")
    object TransactionHistory : Screen("transaction/history")
    object TransactionDetail : Screen("transaction/detail/{id}") {
        fun createRoute(id: Int) = "transaction/detail/$id"
    }
    
    // Expense (Owner only)
    object ExpenseList : Screen("expense")
    object ExpenseForm : Screen("expense/form?id={id}") {
        fun createRoute(id: Int? = null) = if (id != null) "expense/form?id=$id" else "expense/form"
    }
    
    // Notifications
    object Notifications : Screen("notifications")
    
    // Settings
    object ChangePassword : Screen("settings/change_password")
    object EditProfile : Screen("settings/edit_profile")
    object StoreSettings : Screen("settings/store")

    // Kelola Staff (owner only)
    object ManageStaff : Screen("settings/staff")
    
    // Legacy alias
    object Profile : Screen("account")
}

fun resolvePostLoginDestination(userRole: UserRole?): String {
    return when (userRole) {
        // Kasir langsung diarahkan ke halaman transaksi (POS) karena tugasnya
        // melayani penjualan di warung.
        UserRole.KASIR -> Screen.TransactionList.route
        UserRole.OWNER -> Screen.Dashboard.route
        null -> Screen.Dashboard.route
    }
}

