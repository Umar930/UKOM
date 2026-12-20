package com.umar.warunggo.ui.dashboard

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import android.util.Log
import com.umar.warunggo.data.api.BackendRecentTransactionDto
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.DashboardSummary
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.session.SessionManager
import kotlinx.coroutines.async
import kotlinx.coroutines.awaitAll
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch


data class DashboardUiState(
    val isLoading: Boolean = false,
    val error: String? = null,
    val summary: DashboardSummary? = null,
    val userName: String = "",
    val storeName: String = "",
    val userRole: String = "",

    // Transaksi terakhir (sumber data sama seperti halaman Riwayat Transaksi)
    val recentTransactions: List<BackendRecentTransactionDto> = emptyList(),
    val selectedTransaction: BackendRecentTransactionDto? = null,
    val isDetailLoading: Boolean = false,
    val showReceipt: Boolean = false
)

class DashboardViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(DashboardUiState())
    val uiState: StateFlow<DashboardUiState> = _uiState.asStateFlow()

    init {
        loadDashboard()
    }

    fun loadDashboard() {
        viewModelScope.launch {
            _uiState.update {
                it.copy(
                    isLoading = true,
                    error = null,
                    userName = SessionManager.getUser()?.name.orEmpty(),
                    storeName = SessionManager.getUser()?.storeInfo?.name
                        ?: SessionManager.getUser()?.storeName.orEmpty(),
                    userRole = SessionManager.getUser()?.role?.toString().orEmpty()
                )
            }

            try {
                val summaryDeferred = async { RetrofitClient.instance.getDashboardSummary() }
                val lowStockDeferred = async { RetrofitClient.instance.getLowStockProducts(perPage = 50) }
                // Ambil riwayat transaksi terbaru dengan endpoint yang sama dengan
                // halaman Riwayat Transaksi, cukup 3 data terakhir.
                val recentDeferred = async { RetrofitClient.instance.getTransactions(perPage = 3) }

                val summaryResponse = summaryDeferred.await()
                val lowStockResponse = lowStockDeferred.await()
                val recentResponse = recentDeferred.await()

                val summaryDto = summaryResponse.body()?.data
                val lowStockProducts = lowStockResponse.body()?.data?.data.orEmpty().map { it.toUiProduct() }
                val recentTransactions = recentResponse.body()?.data?.data.orEmpty()

                if (summaryDto != null) {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            summary = summaryDto.toDashboardSummary(lowStockProducts),
                            recentTransactions = recentTransactions
                        )
                    }
                } else {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            error = summaryResponse.body()?.message ?: "Gagal memuat dashboard"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        error = "Gagal memuat dashboard: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Muat detail transaksi untuk ditampilkan pada struk dari dashboard.
     */
    fun loadTransactionDetail(transactionId: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isDetailLoading = true, error = null) }
            try {
                val response = RetrofitClient.instance.getTransaction(transactionId)
                if (response.isSuccessful && response.body() != null) {
                    val apiData = response.body()!!.data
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
                                error = null,
                                selectedTransaction = detailTrx,
                                showReceipt = true
                            )
                        }
                    } else {
                        _uiState.update {
                            it.copy(
                                isDetailLoading = false,
                                error = "Data transaksi tidak ditemukan"
                            )
                        }
                    }
                } else {
                    _uiState.update {
                        it.copy(
                            isDetailLoading = false,
                            error = "Gagal memuat detail transaksi: ${response.code()}"
                        )
                    }
                }
            } catch (e: Exception) {
                Log.e("DashboardViewModel", "Gagal memuat detail transaksi", e)
                _uiState.update {
                    it.copy(
                        isDetailLoading = false,
                        error = "Terjadi kesalahan: ${e.message}"
                    )
                }
            }
        }
    }

    fun hideReceipt() {
        _uiState.update { it.copy(showReceipt = false, selectedTransaction = null) }
    }
}
