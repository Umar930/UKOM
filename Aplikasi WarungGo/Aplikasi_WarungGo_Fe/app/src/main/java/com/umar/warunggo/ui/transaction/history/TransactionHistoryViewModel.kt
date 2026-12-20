package com.umar.warunggo.ui.transaction.history

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.google.gson.Gson
import com.umar.warunggo.data.api.BackendRecentTransactionDto
import com.umar.warunggo.data.api.RetrofitClient
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class TransactionHistoryUiState(
    val transactions: List<BackendRecentTransactionDto> = emptyList(),
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val selectedTransaction: BackendRecentTransactionDto? = null,
    val isDetailLoading: Boolean = false,
    val showReceipt: Boolean = false,

    // Pelunasan piutang / kasbon
    val settlingTransactionId: Int? = null,
    val successMessage: String? = null
)

class TransactionHistoryViewModel : ViewModel() {
    private val _uiState = MutableStateFlow(TransactionHistoryUiState())
    val uiState: StateFlow<TransactionHistoryUiState> = _uiState.asStateFlow()

    private val gson = Gson()

    init {
        loadTransactions()
    }

    /**
     * Filter periode yang sedang aktif, disimpan agar refresh/pelunasan piutang
     * tidak menghilangkan filter bulanan/mingguan.
     */
    private var activePeriod: String? = null

    fun loadTransactions(period: String? = null) {
        activePeriod = period

        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            try {
                // Backend mem-filter `date` sebagai tanggal tunggal (whereDate),
                // jadi kata kunci periode harus dikonversi ke rentang tanggal.
                val range = resolvePeriodRange(period)

                val response = RetrofitClient.instance.getTransactions(
                    dateFrom = range?.first,
                    dateTo = range?.second,
                    date = if (range == null) period?.takeIf { it.matches(Regex("^\\d{4}-\\d{2}-\\d{2}$")) } else null
                )
                if (response.isSuccessful) {
                    val body = response.body()
                    val transactionList = body?.data?.data ?: emptyList()
                    _uiState.update {
                        it.copy(
                            transactions = transactionList,
                            isLoading = false
                        )
                    }
                } else {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = "Gagal memuat riwayat: ${response.code()}"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Muat detail transaksi berdasarkan ID untuk ditampilkan di struk.
     */
    fun loadTransactionDetail(transactionId: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isDetailLoading = true, errorMessage = null) }
            try {
                val response = RetrofitClient.instance.getTransaction(transactionId)
                if (response.isSuccessful && response.body() != null) {
                    val body = response.body()!!
                    val apiData = body.data

                    val detailTrx: BackendRecentTransactionDto? = when (apiData) {
                        is Map<*, *> -> {
                            val json = com.google.gson.Gson().toJson(apiData)
                            com.google.gson.Gson().fromJson(json, BackendRecentTransactionDto::class.java)
                        }
                        is BackendRecentTransactionDto -> apiData
                        else -> null
                    }

                    if (detailTrx != null) {
                        _uiState.update {
                            it.copy(
                                isDetailLoading = false,
                                errorMessage = null,
                                selectedTransaction = detailTrx,
                                showReceipt = true
                            )
                        }
                    } else {
                        _uiState.update {
                            it.copy(
                                isDetailLoading = false,
                                errorMessage = "Data transaksi tidak ditemukan"
                            )
                        }
                    }
                } else {
                    _uiState.update {
                        it.copy(
                            isDetailLoading = false,
                            errorMessage = "Gagal memuat detail transaksi: ${response.code()}"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isDetailLoading = false,
                        errorMessage = "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Tandai transaksi piutang sebagai lunas.
     * Status transaksi baru berubah dari pending menjadi paid/completed di sini.
     */
    fun settleTransaction(transactionId: Int) {
        viewModelScope.launch {
            _uiState.update { it.copy(settlingTransactionId = transactionId, errorMessage = null) }

            try {
                val response = RetrofitClient.instance.settleTransaction(transactionId.toString())

                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.update {
                        it.copy(
                            settlingTransactionId = null,
                            successMessage = "Piutang berhasil dilunasi"
                        )
                    }
                    loadTransactions(activePeriod)
                } else {
                    val body = response.errorBody()?.string()
                    val message = try {
                        org.json.JSONObject(body.orEmpty()).optString("message")
                    } catch (e: Exception) {
                        ""
                    }

                    _uiState.update {
                        it.copy(
                            settlingTransactionId = null,
                            errorMessage = message.ifBlank { "Gagal melunasi piutang: ${response.code()}" }
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        settlingTransactionId = null,
                        errorMessage = "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    fun consumeSuccessMessage() {
        _uiState.update { it.copy(successMessage = null) }
    }

    /**
     * Ubah kata kunci periode menjadi rentang tanggal (yyyy-MM-dd).
     * today  -> hari ini
     * weekly -> 7 hari terakhir
     * monthly-> awal bulan s/d akhir bulan berjalan
     */
    private fun resolvePeriodRange(period: String?): Pair<String, String>? {
        val calendar = java.util.Calendar.getInstance()
        val formatter = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.US)

        return when (period?.trim()?.lowercase()) {
            "today" -> {
                val today = formatter.format(calendar.time)
                today to today
            }

            "weekly", "week" -> {
                val end = formatter.format(calendar.time)
                calendar.add(java.util.Calendar.DAY_OF_YEAR, -6)
                formatter.format(calendar.time) to end
            }

            "monthly", "month" -> {
                val start = java.util.Calendar.getInstance().apply {
                    set(java.util.Calendar.DAY_OF_MONTH, 1)
                }
                val end = java.util.Calendar.getInstance().apply {
                    set(java.util.Calendar.DAY_OF_MONTH, getActualMaximum(java.util.Calendar.DAY_OF_MONTH))
                }
                formatter.format(start.time) to formatter.format(end.time)
            }

            else -> null
        }
    }

    fun hideReceipt() {
        _uiState.update { it.copy(showReceipt = false, selectedTransaction = null) }
    }

    fun clearDetail() {
        _uiState.update { it.copy(selectedTransaction = null) }
    }
}
