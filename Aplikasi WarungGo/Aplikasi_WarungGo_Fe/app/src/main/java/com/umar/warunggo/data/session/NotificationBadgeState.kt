package com.umar.warunggo.data.session

import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

/**
 * State global badge notifikasi.
 *
 * Dipakai oleh header di SEMUA halaman agar titik merah + jumlah notifikasi
 * belum dibaca selalu konsisten tanpa perlu memanggil API berulang kali.
 * Nilai diperbarui oleh NotificationViewModel setiap kali data notifikasi
 * dimuat atau ditandai dibaca.
 */
object NotificationBadgeState {

    private val _unreadCount = MutableStateFlow(0)
    val unreadCount: StateFlow<Int> = _unreadCount.asStateFlow()

    private val _hasLowStockAlert = MutableStateFlow(false)
    val hasLowStockAlert: StateFlow<Boolean> = _hasLowStockAlert.asStateFlow()

    private val _hasTransactionAlert = MutableStateFlow(false)
    val hasTransactionAlert: StateFlow<Boolean> = _hasTransactionAlert.asStateFlow()

    fun update(unreadCount: Int, lowStock: Boolean, transaction: Boolean) {
        _unreadCount.value = unreadCount.coerceAtLeast(0)
        _hasLowStockAlert.value = lowStock
        _hasTransactionAlert.value = transaction
    }

    fun reset() {
        _unreadCount.value = 0
        _hasLowStockAlert.value = false
        _hasTransactionAlert.value = false
    }
}
