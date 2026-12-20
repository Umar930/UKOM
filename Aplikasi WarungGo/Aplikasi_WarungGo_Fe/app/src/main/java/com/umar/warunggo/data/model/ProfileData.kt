package com.umar.warunggo.data.model

import com.google.gson.annotations.SerializedName

/**
 * User profile data model
 * Uses UserRole and StoreInfo from User.kt
 */
data class ProfileData(
    val id: String,
    val fullName: String,
    val email: String,
    val phone: String,
    val role: UserRole,
    val avatarUrl: String?,
    val joinDate: Long,
    val lastLogin: Long,

    @SerializedName("store")
    val storeInfo: StoreInfo
)

/**
 * Business summary statistics
 */
data class BusinessSummary(
    val totalProducts: Int,
    val totalTransactions: Int,
    val monthlyRevenue: Double,
    val monthlyProfit: Double
) {
    fun getFormattedRevenue(): String = "Rp ${"%,d".format(monthlyRevenue.toLong())}"
    fun getFormattedProfit(): String = "Rp ${"%,d".format(monthlyProfit.toLong())}"
}

/**
 * Settings menu item model
 */
data class SettingsMenuItem(
    val id: String,
    val title: String,
    val icon: androidx.compose.ui.graphics.vector.ImageVector,
    val hasTrailing: Boolean = true
)

