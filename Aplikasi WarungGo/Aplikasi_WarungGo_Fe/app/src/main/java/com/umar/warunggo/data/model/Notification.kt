package com.umar.warunggo.data.model

import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Notification Model
 *
 * [rawType] menyimpan tipe asli dari backend (product_alert, new_order, dll)
 * agar ikon & label notifikasi bisa dibedakan per kondisi.
 */
data class Notification(
    val id: Int,
    val title: String,
    val message: String,
    val type: NotificationType,
    val isRead: Boolean = false,
    val createdAt: Long = System.currentTimeMillis(),
    val data: Map<String, Any>? = null,
    val rawType: String? = null
) {
    /**
     * Keterangan waktu real-time (dihitung ulang setiap kali [nowMillis] berubah).
     */
    fun getFormattedTime(nowMillis: Long = System.currentTimeMillis()): String {
        val diff = (nowMillis - createdAt).coerceAtLeast(0L)

        return when {
            diff < 60_000L -> "Baru saja"
            diff < 3_600_000L -> "${diff / 60_000L} menit lalu"
            diff < 86_400_000L -> "${diff / 3_600_000L} jam lalu"
            diff < 604_800_000L -> "${diff / 86_400_000L} hari lalu"
            else -> {
                val sdf = SimpleDateFormat("dd MMM yyyy, HH:mm", Locale("id", "ID"))
                sdf.format(Date(createdAt))
            }
        }
    }

    /** Tanggal & jam lengkap untuk tooltip/subjudul. */
    fun getFullDateTime(): String {
        val sdf = SimpleDateFormat("dd MMM yyyy, HH:mm", Locale("id", "ID"))
        return sdf.format(Date(createdAt))
    }
}

/**
 * Notification Type (dipakai untuk warna & filter)
 */
enum class NotificationType(val displayName: String) {
    LOW_STOCK("Stok Produk"),
    NEW_ORDER("Pesanan Baru"),
    TRANSACTION("Transaksi"),
    USER("Pengguna"),
    EXPENSE("Pengeluaran"),
    SYSTEM("Sistem"),
    REPORT("Laporan"),
    OTHER("Lainnya")
}

/**
 * Opsi filter tipe notifikasi pada halaman notifikasi aplikasi.
 * Nilai [apiValue] sama dengan kolom `type` pada tabel notifications.
 */
data class NotificationTypeFilter(
    val label: String,
    val apiValue: String?
) {
    companion object {
        val options = listOf(
            NotificationTypeFilter("Semua Tipe", null),
            NotificationTypeFilter("Stok Produk", "product_alert"),
            NotificationTypeFilter("Pesanan Baru", "new_order"),
            NotificationTypeFilter("Transaksi", "transaction"),
            NotificationTypeFilter("Pengguna", "user_alert")
        )
    }
}
