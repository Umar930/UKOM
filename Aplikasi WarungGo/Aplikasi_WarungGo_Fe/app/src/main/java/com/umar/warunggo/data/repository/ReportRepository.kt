package com.umar.warunggo.data.repository

import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.*
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

object ReportRepository {

    suspend fun getSummary(
        period: PeriodType,
        customRange: SummaryDateRange? = null
    ): Result<SummaryReport> {
        return try {
            val periodString = period.name.lowercase()
            var startDateStr: String? = null
            var endDateStr: String? = null

            if (period == PeriodType.CUSTOM && customRange != null) {
                val formatter = SimpleDateFormat("yyyy-MM-dd", Locale.US)
                startDateStr = formatter.format(Date(customRange.startDate))
                endDateStr = formatter.format(Date(customRange.endDate))
            }

            val response = RetrofitClient.instance.getSalesReport(periodString, startDateStr, endDateStr)
            
            if (response.isSuccessful && response.body()?.data != null) {
                val data = response.body()!!.data!!
                Result.success(
                    SummaryReport(
                        revenue = data.totalSales,
                        transactionCount = data.totalTransactions,
                        averageTransaction = data.averageTransaction,
                        estimatedProfit = null,
                        revenueTrend = data.dailyBreakdown.map { it.total.toFloat() },
                        topProducts = emptyList(),
                        lowStockProducts = emptyList(),
                        comparison = null
                    )
                )
            } else {
                Result.failure(Exception("Gagal mengambil laporan: " + response.code().toString()))
            }

        } catch (e: Exception) {
            Result.failure(Exception("Terjadi kesalahan: " + e.message))
        }
    }
}
