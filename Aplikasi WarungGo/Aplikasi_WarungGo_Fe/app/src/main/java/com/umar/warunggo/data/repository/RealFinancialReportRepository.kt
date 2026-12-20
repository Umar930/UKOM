package com.umar.warunggo.data.repository

import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.api.toBestSellerProduct
import com.umar.warunggo.data.api.toChartData
import com.umar.warunggo.data.api.toExpenseCategories
import com.umar.warunggo.data.api.toFinancialSummary
import com.umar.warunggo.data.api.toTransactionItem
import com.umar.warunggo.data.model.*
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

class RealFinancialReportRepository : FinancialReportRepository {

    private fun formatDate(dateLong: Long?): String? {
        if (dateLong == null) return null
        val formatter = SimpleDateFormat("yyyy-MM-dd", Locale.US)
        return formatter.format(Date(dateLong))
    }

    override suspend fun getFinancialSummary(
        period: ReportPeriod,
        dateRange: DateRange?
    ): Result<FinancialSummary> {
        return try {
            val salesResponse = RetrofitClient.instance.getSalesReport(
                period = period.value.lowercase(),
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )
            val profitResponse = RetrofitClient.instance.getProfitReport(
                period = period.value.lowercase(),
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )

            val salesData = salesResponse.body()?.data
            val profitData = profitResponse.body()?.data

            if (salesResponse.isSuccessful && salesData != null && profitResponse.isSuccessful && profitData != null) {
                Result.success(profitData.toFinancialSummary(salesData.totalTransactions))
            } else {
                Result.failure(Exception("Error: ${salesResponse.code()} / ${profitResponse.code()}"))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Network error: " + e.message))
        }
    }

    override suspend fun getChartData(
        period: ReportPeriod,
        dateRange: DateRange?
    ): Result<List<ChartDataPoint>> {
        return try {
            val salesResponse = RetrofitClient.instance.getSalesReport(
                period = period.value,
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )
            val expenseResponse = RetrofitClient.instance.getExpenseReport(
                period = period.value,
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )

            val salesData = salesResponse.body()?.data
            val expenseData = expenseResponse.body()?.data

            if (salesResponse.isSuccessful && salesData != null && expenseResponse.isSuccessful && expenseData != null) {
                val expenseByDate = expenseData.dailyBreakdown.associateBy({ it.date }, { it.total })
                Result.success(
                    salesData.dailyBreakdown.map { salesPoint ->
                        ChartDataPoint(
                            label = salesPoint.date,
                            revenue = salesPoint.total,
                            expense = expenseByDate[salesPoint.date] ?: 0.0,
                            profit = salesPoint.total - (expenseByDate[salesPoint.date] ?: 0.0)
                        )
                    }
                )
            } else {
                Result.failure(Exception("Error: ${salesResponse.code()} / ${expenseResponse.code()}"))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Network error: " + e.message))
        }
    }

    override suspend fun getExpenseBreakdown(
        period: ReportPeriod,
        dateRange: DateRange?
    ): Result<List<ExpenseCategoryData>> {
        return try {
            val response = RetrofitClient.instance.getExpenseReport(
                period = period.value,
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )
            if (response.isSuccessful && response.body()?.data != null) {
                Result.success(response.body()!!.data!!.toExpenseCategories())
            } else {
                Result.failure(Exception("Error: " + response.code()))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Network error: " + e.message))
        }
    }

    override suspend fun getBestSellerProducts(
        period: ReportPeriod,
        limit: Int,
        dateRange: DateRange?
    ): Result<List<BestSellerProduct>> {
        return try {
            val response = RetrofitClient.instance.getBestSellerProducts(
                period = period.value,
                startDate = formatDate(dateRange?.startDate),
                endDate = formatDate(dateRange?.endDate)
            )

            val body = response.body()
            if (response.isSuccessful && body != null) {

                val bestSellers = body.data?.take(limit)?.map { it.toBestSellerProduct() } ?: emptyList()
                Result.success(bestSellers)
            } else {
                Result.failure(Exception("Error: ${response.code()}"))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Network error: " + e.message))
        }
    }

    override suspend fun getRecentTransactions(limit: Int): Result<List<TransactionItem>> {
        return try {
            val response = RetrofitClient.instance.getDashboardSummary()
            if (response.isSuccessful && response.body()?.data != null) {
                Result.success(
                    response.body()!!.data!!.recentTransactions
                        .take(limit)
                        .map { it.toTransactionItem() }
                )
            } else {
                Result.failure(Exception("Error: " + response.code()))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Network error: " + e.message))
        }
    }
}
