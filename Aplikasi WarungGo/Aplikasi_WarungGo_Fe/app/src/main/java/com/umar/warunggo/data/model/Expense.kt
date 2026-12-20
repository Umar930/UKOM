package com.umar.warunggo.data.model
import com.google.gson.annotations.SerializedName


import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Expense Model - sesuai backend pengeluaran
 */
data class Expense(
    val id: Int,

    @SerializedName("title")
    val title: String,

    // Jumlah barang yang dibeli (mis. "2 dus", "5 kg"), opsional.
    @SerializedName("amount")
    val amount: String? = null,

    // Total harga pengeluaran (wajib diisi di backend).
    @SerializedName("total_price")
    val totalPrice: Double = 0.0,

    @SerializedName("note")
    val notes: String? = null,

    @SerializedName("expense_date")
    val date: Long,

    val category: ExpenseCategory = ExpenseCategory.OTHER,
    val createdBy: String? = null,
    val createdAt: Long = System.currentTimeMillis()
) {
    fun getFormattedAmount(): String = "Rp ${"%,d".format(totalPrice.toLong()).replace(',', '.')}"
    
    fun getFormattedDate(): String {
        val sdf = SimpleDateFormat("dd MMM yyyy", Locale("id", "ID"))
        return sdf.format(Date(date))
    }
}

/**
 * Expense Category
 */
enum class ExpenseCategory(val displayName: String) {
    OPERATIONAL("Operasional"),
    SALARY("Gaji"),
    UTILITY("Utilitas"),
    RENT("Sewa"),
    SUPPLIES("Perlengkapan"),
    MAINTENANCE("Perawatan"),
    MARKETING("Marketing"),
    OTHER("Lainnya")
}

/**
 * Expense form data
 */
data class ExpenseFormData(
    val title: String = "",
    val amount: String = "",
    val notes: String = "",
    val date: Long = System.currentTimeMillis(),
    val category: ExpenseCategory = ExpenseCategory.OTHER
) {
    val titleError: String? get() = if (title.isBlank()) "Judul tidak boleh kosong" else null
    val amountError: String? get() = when {
        amount.isBlank() -> "Nominal tidak boleh kosong"
        amount.toDoubleOrNull() == null -> "Nominal tidak valid"
        amount.toDouble() <= 0 -> "Nominal harus lebih dari 0"
        else -> null
    }
    val isValid: Boolean get() = titleError == null && amountError == null
}
