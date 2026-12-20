package com.umar.warunggo.ui.notification

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.Notification
import com.umar.warunggo.data.model.NotificationType
import com.umar.warunggo.data.model.NotificationTypeFilter
import com.umar.warunggo.data.session.NotificationBadgeState
import com.umar.warunggo.data.session.SessionManager
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import java.util.Calendar

/** Jumlah notifikasi maksimal per halaman. */
const val NOTIFICATIONS_PER_PAGE = 10

data class NotificationUiState(
    val isLoading: Boolean = false,
    val notifications: List<Notification> = emptyList(),
    val unreadCount: Int = 0,
    val hasLowStockAlert: Boolean = false,
    val hasTransactionAlert: Boolean = false,
    val error: String? = null,

    // Pagination (server side, 10 per halaman, terbaru di halaman 1)
    val currentPage: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,

    // Filter
    val showFilterSheet: Boolean = false,
    val filterType: NotificationTypeFilter = NotificationTypeFilter.options.first(),
    val filterMonth: Int? = null,          // 1..12, null = semua bulan
    val filterYear: Int? = null,           // null = semua tahun
    val filterTimeFrom: String = "",       // format HH:mm
    val filterTimeTo: String = "",         // format HH:mm
    val successMessage: String? = null
) {
    val hasActiveFilter: Boolean
        get() = filterType.apiValue != null ||
            filterMonth != null ||
            filterYear != null ||
            filterTimeFrom.isNotBlank() ||
            filterTimeTo.isNotBlank()
}

class NotificationViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(NotificationUiState())
    val uiState: StateFlow<NotificationUiState> = _uiState.asStateFlow()

    init {
        loadNotifications()
    }

    /** Ambil notifikasi halaman tertentu dari backend (terbaru selalu di atas). */
    fun loadNotifications(page: Int = 1) {
        val state = _uiState.value

        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }

            try {
                val dateFrom = buildDateFrom(state)
                val dateTo = buildDateTo(state)

                val response = RetrofitClient.instance.getNotifications(
                    perPage = NOTIFICATIONS_PER_PAGE,
                    page = page,
                    type = state.filterType.apiValue,
                    dateFrom = dateFrom,
                    dateTo = dateTo,
                    timeFrom = state.filterTimeFrom.takeIf { it.isNotBlank() }?.let(::normalizeTime),
                    timeTo = state.filterTimeTo.takeIf { it.isNotBlank() }?.let(::normalizeTime)
                )

                val body = response.body()

                if (response.isSuccessful && body?.success == true) {
                    val paginated = body.data
                    val notifications = paginated?.data.orEmpty().map { it.toNotification() }

                    val unreadResponse = RetrofitClient.instance.getUnreadNotificationCount()
                    val unreadCount = unreadResponse.body()?.data?.get("unread_count") ?: 0

                    val hasLowStock = notifications.any {
                        !it.isRead && it.type == NotificationType.LOW_STOCK
                    }
                    val hasTransaction = notifications.any {
                        !it.isRead && (
                            it.type == NotificationType.TRANSACTION ||
                                it.type == NotificationType.NEW_ORDER
                            )
                    }

                    NotificationBadgeState.update(unreadCount, hasLowStock, hasTransaction)

                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            notifications = notifications,
                            unreadCount = unreadCount,
                            hasLowStockAlert = hasLowStock,
                            hasTransactionAlert = hasTransaction,
                            currentPage = paginated?.currentPage ?: page,
                            lastPage = (paginated?.lastPage ?: 1).coerceAtLeast(1),
                            total = paginated?.total ?: notifications.size
                        )
                    }
                } else {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            error = body?.message?.takeIf { message -> message.isNotBlank() }
                                ?: "Gagal memuat notifikasi (kode ${response.code()})"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        error = "Gagal memuat notifikasi: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Perbarui badge notifikasi pada ikon header tanpa memuat daftar penuh.
     * Dipanggil berkala dari NavGraph agar badge selalu terbaru.
     */
    fun refreshBadge() {
        if (SessionManager.token.value.isNullOrBlank()) return

        viewModelScope.launch {
            try {
                val unreadResponse = RetrofitClient.instance.getUnreadNotificationCount()
                val unreadCount = unreadResponse.body()?.data?.get("unread_count") ?: 0

                val unreadResponseList = RetrofitClient.instance.getNotifications(
                    isRead = false,
                    perPage = 20
                )
                val unreadItems = unreadResponseList.body()?.data?.data.orEmpty()
                    .map { it.toNotification() }

                val hasLowStock = unreadItems.any { it.type == NotificationType.LOW_STOCK }
                val hasTransaction = unreadItems.any {
                    it.type == NotificationType.TRANSACTION || it.type == NotificationType.NEW_ORDER
                }

                NotificationBadgeState.update(unreadCount, hasLowStock, hasTransaction)
            } catch (_: Exception) {
                // diamkan: badge akan dicoba lagi pada siklus berikutnya
            }
        }
    }

    fun openFilterSheet() = _uiState.update { it.copy(showFilterSheet = true) }
    fun closeFilterSheet() = _uiState.update { it.copy(showFilterSheet = false) }

    fun selectFilterType(type: NotificationTypeFilter) {
        _uiState.update { it.copy(filterType = type) }
    }

    fun selectFilterMonth(month: Int?) {
        _uiState.update { it.copy(filterMonth = month) }
    }

    fun selectFilterYear(year: Int?) {
        _uiState.update { it.copy(filterYear = year) }
    }

    fun updateFilterTimeFrom(value: String) {
        _uiState.update { it.copy(filterTimeFrom = value.take(5)) }
    }

    fun updateFilterTimeTo(value: String) {
        _uiState.update { it.copy(filterTimeTo = value.take(5)) }
    }

    /** Terapkan filter lalu muat ulang dari halaman pertama. */
    fun applyFilters() {
        _uiState.update { it.copy(showFilterSheet = false) }
        loadNotifications(1)
    }

    fun resetFilters() {
        _uiState.update {
            it.copy(
                filterType = NotificationTypeFilter.options.first(),
                filterMonth = null,
                filterYear = null,
                filterTimeFrom = "",
                filterTimeTo = "",
                showFilterSheet = false
            )
        }
        loadNotifications(1)
    }

    fun nextPage() {
        val state = _uiState.value
        if (state.currentPage < state.lastPage) loadNotifications(state.currentPage + 1)
    }

    fun previousPage() {
        val state = _uiState.value
        if (state.currentPage > 1) loadNotifications(state.currentPage - 1)
    }

    fun goToPage(page: Int) {
        val state = _uiState.value
        if (page in 1..state.lastPage && page != state.currentPage) loadNotifications(page)
    }

    fun markNotificationAsRead(notificationId: Int) {
        viewModelScope.launch {
            // Optimistic update supaya UI langsung berubah.
            _uiState.update { state ->
                val target = state.notifications.find { it.id == notificationId }
                val updated = state.notifications.map {
                    if (it.id == notificationId) it.copy(isRead = true) else it
                }
                val newUnread = if (target?.isRead == false) {
                    (state.unreadCount - 1).coerceAtLeast(0)
                } else {
                    state.unreadCount
                }

                NotificationBadgeState.update(
                    newUnread,
                    updated.any { !it.isRead && it.type == NotificationType.LOW_STOCK },
                    updated.any {
                        !it.isRead && (
                            it.type == NotificationType.TRANSACTION ||
                                it.type == NotificationType.NEW_ORDER
                            )
                    }
                )

                state.copy(notifications = updated, unreadCount = newUnread)
            }

            try {
                RetrofitClient.instance.markNotificationAsRead(notificationId.toString())
            } catch (_: Exception) {
                // abaikan: state lokal sudah diperbarui
            }
        }
    }

    /**
     * Tandai semua notifikasi dibaca. Setelah berhasil, seluruh notifikasi
     * yang tadinya di bagian "Belum Dibaca" menyatu dengan daftar lainnya.
     */
    fun markAllAsRead() {
        viewModelScope.launch {
            try {
                RetrofitClient.instance.markAllNotificationsAsRead()
            } catch (_: Exception) {
                // tetap coba muat ulang
            }

            _uiState.update { it.copy(notifications = it.notifications.map { n -> n.copy(isRead = true) }) }
            NotificationBadgeState.update(0, false, false)

            loadNotifications(_uiState.value.currentPage)
        }
    }

    fun consumeSuccessMessage() {
        _uiState.update { it.copy(successMessage = null) }
    }

    // ===================== Helper tanggal & waktu =====================

    private fun buildDateFrom(state: NotificationUiState): String? {
        val month = state.filterMonth
        val year = state.filterYear ?: if (month != null) currentYear() else null

        if (month == null || year == null) return null

        return String.format("%04d-%02d-01", year, month)
    }

    private fun buildDateTo(state: NotificationUiState): String? {
        val month = state.filterMonth
        val year = state.filterYear ?: if (month != null) currentYear() else null

        if (month == null || year == null) return null

        val calendar = Calendar.getInstance().apply {
            set(Calendar.YEAR, year)
            set(Calendar.MONTH, month - 1)
            set(Calendar.DAY_OF_MONTH, 1)
        }
        val lastDay = calendar.getActualMaximum(Calendar.DAY_OF_MONTH)

        return String.format("%04d-%02d-%02d", year, month, lastDay)
    }

    private fun currentYear(): Int = Calendar.getInstance().get(Calendar.YEAR)

    /** Ubah "8:30" -> "08:30" agar dikenali MySQL. */
    private fun normalizeTime(value: String): String? {
        val parts = value.trim().split(":")
        if (parts.size != 2) return value.takeIf { it.matches(Regex("^\\d{2}:\\d{2}$")) }

        val hour = parts[0].toIntOrNull() ?: return null
        val minute = parts[1].toIntOrNull() ?: return null

        if (hour !in 0..23 || minute !in 0..59) return null

        return String.format("%02d:%02d", hour, minute)
    }
}
