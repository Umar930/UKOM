package com.umar.warunggo.ui.report

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.model.*
import com.umar.warunggo.data.repository.RealFinancialReportRepository
import com.umar.warunggo.data.repository.FinancialReportRepository
import kotlinx.coroutines.async
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import kotlinx.coroutines.supervisorScope

/**
 * ViewModel for Financial Report Screen
 * Manages business logic and state for financial reporting
 */
class FinancialReportViewModel(
    private val repository: FinancialReportRepository = RealFinancialReportRepository()
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(FinancialReportUiState())
    val uiState: StateFlow<FinancialReportUiState> = _uiState.asStateFlow()
    
    init {
        loadReport()
    }
    
    /**
     * Load complete financial report
     */
    fun loadReport(isSilentRefresh: Boolean = false) {
        viewModelScope.launch {
            if (!isSilentRefresh) {
                _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            }
            
            try {
                // Load all data in parallel
                val period = _uiState.value.selectedPeriod
                val dateRange = _uiState.value.customDateRange

                supervisorScope {
                    val summaryDeferred = async { repository.getFinancialSummary(period, dateRange) }
                    val chartDeferred = async { repository.getChartData(period, dateRange) }
                    val expenseDeferred = async { repository.getExpenseBreakdown(period, dateRange) }
                    val bestSellersDeferred = async { repository.getBestSellerProducts(period, 8, dateRange) }
                    val transactionsDeferred = async { repository.getRecentTransactions(5) }

                    val summaryResult = summaryDeferred.await()
                    val chartResult = chartDeferred.await()
                    val expenseResult = expenseDeferred.await()
                    val bestSellersResult = bestSellersDeferred.await()
                    val transactionsResult = transactionsDeferred.await()

                    val firstFailure = listOf(
                        summaryResult, chartResult, expenseResult, bestSellersResult, transactionsResult
                    ).firstOrNull { it.isFailure }

                    if (firstFailure != null && _uiState.value.summary == null) {
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                errorMessage = firstFailure.exceptionOrNull()?.message ?: "Gagal memuat data dari server"
                            )
                        }
                    } else {
                        _uiState.update {
                            it.copy(
                                summary = summaryResult.getOrNull(),
                                chartData = chartResult.getOrNull() ?: emptyList(),
                                expenseCategories = expenseResult.getOrNull() ?: emptyList(),
                                bestSellerProducts = bestSellersResult.getOrNull() ?: emptyList(),
                                recentTransactions = transactionsResult.getOrNull() ?: emptyList(),
                                isLoading = false,
                                errorMessage = null
                            )
                        }
                    }
                }

            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = "Gagal memuat data: ${e.message}"
                    )
                }
            }
        }
    }
    
    /**
     * Refresh data
     */
    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isRefreshing = true) }
            loadReport()
            _uiState.update { it.copy(isRefreshing = false) }
        }
    }
    
    /**
     * Change period selection
     */
    fun selectPeriod(period: ReportPeriod) {
        _uiState.update {
            it.copy(
                selectedPeriod = period,
                customDateRange = if (period != ReportPeriod.CUSTOM) null else it.customDateRange
            )
        }
        loadReport()
    }
    
    /**
     * Set custom date range
     */
    fun setCustomDateRange(dateRange: DateRange) {
        _uiState.update {
            it.copy(
                selectedPeriod = ReportPeriod.CUSTOM,
                customDateRange = dateRange,
                showDatePicker = false
            )
        }
        loadReport()
    }
    
    /**
     * Change chart type
     */
    fun selectChartType(chartType: ChartType) {
        _uiState.update { it.copy(selectedChartType = chartType) }
    }
    
    /**
     * Show filter dialog
     */
    fun showFilterDialog() {
        _uiState.update { it.copy(showFilterDialog = true) }
    }
    
    /**
     * Hide filter dialog
     */
    fun hideFilterDialog() {
        _uiState.update { it.copy(showFilterDialog = false) }
    }
    
    /**
     * Show export dialog
     */
    fun showExportDialog() {
        _uiState.update { it.copy(showExportDialog = true) }
    }
    
    /**
     * Hide export dialog
     */
    fun hideExportDialog() {
        _uiState.update { it.copy(showExportDialog = false) }
    }
    
    /**
     * Show date picker
     */
    fun showDatePicker() {
        _uiState.update { it.copy(showDatePicker = true) }
    }
    
    /**
     * Hide date picker
     */
    fun hideDatePicker() {
        _uiState.update { it.copy(showDatePicker = false) }
    }
    
    /**
     * Export to PDF (placeholder)
     */
    fun exportToPdf() {
        // TODO: Implement PDF export
        hideExportDialog()
    }
    
    /**
     * Export to Excel (placeholder)
     */
    fun exportToExcel() {
        // TODO: Implement Excel export
        hideExportDialog()
    }
    
    /**
     * Share report (placeholder)
     */
    fun shareReport() {
        // TODO: Implement share functionality
        hideExportDialog()
    }
}

