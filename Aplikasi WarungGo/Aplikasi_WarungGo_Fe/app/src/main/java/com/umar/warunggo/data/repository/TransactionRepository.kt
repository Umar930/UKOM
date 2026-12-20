package com.umar.warunggo.data.repository

import android.util.Log
import com.umar.warunggo.data.api.DirectTransactionRequest
import com.umar.warunggo.data.api.DirectTransactionResponse
import com.umar.warunggo.data.api.MidtransPaymentRequest
import com.umar.warunggo.data.api.MidtransPaymentResponse
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.api.TransactionItemInput
import com.umar.warunggo.data.api.resolvePaymentMethodId
import com.umar.warunggo.data.model.*
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.text.SimpleDateFormat
import java.util.*

/**
 * Ambil pesan error yang mudah dibaca dari body error Laravel.
 * Contoh body: {"payment_method_id":["Metode pembayaran wajib dipilih"],"items.0.qty":["Jumlah produk wajib diisi"]}
 */
fun extractBackendErrorMessage(errorBody: String?): String? {
    if (errorBody.isNullOrBlank()) return null

    // Coba ambil dari JSON terstruktur
    return try {
        val jsonObject = org.json.JSONObject(errorBody)
        var message = jsonObject.optString("message")

        // Jika ada "errors" (validasi Laravel), gabungkan semua pesan
        val errors = jsonObject.optJSONObject("errors")
        if (errors != null) {
            val messages = mutableListOf<String>()
            val keys = errors.keys()
            while (keys.hasNext()) {
                val key = keys.next()
                val arr = errors.optJSONArray(key)
                if (arr != null && arr.length() > 0) {
                    messages.add(arr.getString(0))
                }
            }
            if (messages.isNotEmpty()) {
                message = messages.joinToString("\n")
            }
        }

if (message.isNotBlank()) message else errorBody
    } catch (_: Exception) {
        errorBody
    }
}

/**
 * Ekstrak URL pembayaran dari response JSON mentah (Midtrans).
 * Mencoba berbagai key yang mungkin dipakai backend:
 * payment_url, snap_url, redirect_url, redirectUrl, snap_token, token, url, link, dll.
 * Juga menelusuri objek "data" / "result" bersarang.
 */
fun extractPaymentUrlFromJson(json: String?): String? {
    if (json.isNullOrBlank()) return null
    return try {
        extractUrlRecursive(org.json.JSONObject(json))
    } catch (_: Exception) {
        null
    }
}

private fun extractUrlRecursive(jsonObject: org.json.JSONObject): String? {
    val urlKeys = listOf(
        "payment_url", "snap_url", "redirect_url", "redirectUrl",
        "snap_token", "token", "url", "link", "paymentUrl", "snapUrl",
        "checkout_url", "checkoutUrl", "deeplink_url", "deep_link"
    )

    // 1) Cek key URL langsung di level ini
    for (key in urlKeys) {
        val value = jsonObject.optString(key, "")
        if (value.isNotBlank() && value.startsWith("http")) {
            return value
        }
    }

    // 2) Cek "data" bersarang
    jsonObject.optJSONObject("data")?.let { nested ->
        extractUrlRecursive(nested)?.let { return it }
    }

    // 3) Cek "result" bersarang
    jsonObject.optJSONObject("result")?.let { nested ->
        extractUrlRecursive(nested)?.let { return it }
    }

    return null
}

object TransactionRepository {

    private val _transactions = MutableStateFlow<List<Transaction>>(emptyList())
    val transactions: StateFlow<List<Transaction>> = _transactions.asStateFlow()

    private val _paymentStatus = MutableStateFlow<Map<String, PaymentStatus>>(emptyMap())
    val paymentStatus: StateFlow<Map<String, PaymentStatus>> = _paymentStatus.asStateFlow()
    
    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    fun generateTransactionId(): String {
        val dateFormat = SimpleDateFormat("yyyyMMddHHmmss", Locale("id", "ID"))
        val timestamp = dateFormat.format(Date())
        val random = (1000..9999).random()
        return "TRX$timestamp$random"
    }

    suspend fun fetchTransactions() {
        _isLoading.value = true
        _error.value = null
        try {
            val response = RetrofitClient.instance.getTransactions()
            if (response.isSuccessful) {
                _transactions.value = emptyList()
            } else {
                _error.value = "Gagal memuat transaksi: ${response.code()}"
            }
        } catch (e: Exception) {
            _error.value = "Koneksi bermasalah: ${e.message}"
            Log.e("TransactionRepository", "Fetch error: ${e.message}", e)
        } finally {
            _isLoading.value = false
        }
    }

    suspend fun submitTransaction(transaction: Transaction): Result<Transaction> {
        return try {
            val response = RetrofitClient.instance.submitTransaction(transaction)
            if (response.isSuccessful) {
                val currentTransactions = _transactions.value.toMutableList()
                currentTransactions.add(0, transaction)
                _transactions.value = currentTransactions

                val initialStatus = when (transaction.paymentMethodEnum?.name?.uppercase()) {
                    "QRIS", "TRANSFER", "E_WALLET", "ONLINE" -> PaymentStatus.PENDING
                    "CREDIT", "RECEIVABLE" -> PaymentStatus.PENDING
                    else -> PaymentStatus.SUCCESS
                }
                updatePaymentStatus(transaction.id, initialStatus)

                Result.success(transaction)
            } else {
                Result.failure(Exception("Gagal memproses transaksi: ${response.code()}"))
            }
        } catch (e: Exception) {
            Result.failure(Exception("Terjadi kesalahan: ${e.message}"))
        }
    }

    suspend fun checkPaymentStatus(transactionId: String): PaymentStatus {
        val currentStatus = _paymentStatus.value[transactionId] ?: PaymentStatus.PENDING
        if (currentStatus == PaymentStatus.SUCCESS ||
            currentStatus == PaymentStatus.FAILED ||
            currentStatus == PaymentStatus.CANCELLED) {
            return currentStatus
        }

        try {
            val response = RetrofitClient.instance.getTransaction(transactionId)
            if (response.isSuccessful) {
                updatePaymentStatus(transactionId, PaymentStatus.SUCCESS)
                return PaymentStatus.SUCCESS
            }
        } catch (e: Exception) {
        }
        
        return currentStatus
    }

    private fun updatePaymentStatus(transactionId: String, status: PaymentStatus) {
        val currentStatuses = _paymentStatus.value.toMutableMap()
        currentStatuses[transactionId] = status
        _paymentStatus.value = currentStatuses
    }

    suspend fun cancelPayment(transactionId: String): Result<Unit> {
        return try {
            updatePaymentStatus(transactionId, PaymentStatus.CANCELLED)
            Result.success(Unit)
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    fun getAllTransactions(): List<Transaction> = _transactions.value

    fun getTransactionById(id: String): Transaction? {
        return _transactions.value.find { it.id == id }
    }

    fun getTransactionsByDateRange(startDate: Long, endDate: Long): List<Transaction> {
        return _transactions.value.filter {
            it.transactionDate in startDate..endDate
        }
    }

    fun getTodayTransactions(): List<Transaction> {
        val calendar = Calendar.getInstance()
        calendar.set(Calendar.HOUR_OF_DAY, 0)
        calendar.set(Calendar.MINUTE, 0)
        calendar.set(Calendar.SECOND, 0)
        calendar.set(Calendar.MILLISECOND, 0)
        val startOfDay = calendar.timeInMillis

        calendar.add(Calendar.DAY_OF_MONTH, 1)
        val endOfDay = calendar.timeInMillis

        return getTransactionsByDateRange(startOfDay, endOfDay)
    }

    fun getTodayTotalSales(): Double {
        return getTodayTransactions()
            .filter { _paymentStatus.value[it.id] == PaymentStatus.SUCCESS }
            .sumOf { it.total }
    }

    fun getTodayTransactionCount(): Int {
        return getTodayTransactions()
            .filter { _paymentStatus.value[it.id] == PaymentStatus.SUCCESS }
            .size
    }

fun clearAllTransactions() {
        _transactions.value = emptyList()
        _paymentStatus.value = emptyMap()
    }

/**
     * Submit direct transaction (Tunai / Piutang) ke backend Laravel
     */
suspend fun submitDirectTransaction(
        paymentMethod: String,
        items: List<CartItem>,
        discount: Double = 0.0,
        tax: Double = 0.0,
        paidAmount: Double? = null,
        customerName: String? = null
    ): Result<DirectTransactionResponse> {
        return try {
            // Payment method yang dipakai untuk endpoint langsung (Tunai/Piutang)
            val directMethod = if (paymentMethod.equals("receivable", true)) "receivable" else "cash"

            // Ambil daftar metode pembayaran dari backend untuk resolve payment_method_id
            val paymentMethods = runCatching {
                RetrofitClient.instance.getPaymentMethods().body()?.data ?: emptyList()
            }.getOrDefault(emptyList())
            Log.d("TransactionRepository", "Payment methods dari backend: $paymentMethods")

            val paymentMethodId = resolvePaymentMethodId(directMethod, paymentMethods)
            Log.d("TransactionRepository", "Resolved payment_method_id untuk '$directMethod': $paymentMethodId")

            val itemInputs = items.map { item ->
                TransactionItemInput(
                    productId = item.product.id,
                    qty = item.quantity
                )
            }

            val request = DirectTransactionRequest(
                paymentMethodId = paymentMethodId,
                items = itemInputs,
                discount = discount,
                tax = tax,
                paidAmount = paidAmount,
                customerName = customerName
            )

            val response = RetrofitClient.instance.createDirectTransaction(request)
            if (response.isSuccessful) {
                val body = response.body()
                if (body?.data != null) {
                    Result.success(body)
                } else {
                    // Fallback: buat response sukses lokal jika backend mengembalikan data kosong
                    Result.success(
                        DirectTransactionResponse(
                            success = true,
                            message = "Transaksi berhasil",
                            data = response.body()?.data
                        )
                    )
                }
            } else {
                val errorBody = response.errorBody()?.string()
                Log.e("TransactionRepository", "Direct transaction gagal (${response.code()}): $errorBody")
                Result.failure(
                    Exception(extractBackendErrorMessage(errorBody) ?: "Gagal memproses transaksi: ${response.code()}")
                )
            }
        } catch (e: Exception) {
            Result.failure(Exception(e.message ?: "Terjadi kesalahan: ${e.message}"))
        }
    }

/**
     * Buat pembayaran online Midtrans (Snap Token & URL)
     */
    suspend fun createMidtransPayment(
        items: List<CartItem>,
        discount: Double = 0.0,
        tax: Double = 0.0
    ): Result<MidtransPaymentResponse> {
        return try {
            // Ambil daftar metode pembayaran untuk resolve payment_method_id
            val paymentMethods = runCatching {
                RetrofitClient.instance.getPaymentMethods().body()?.data ?: emptyList()
            }.getOrDefault(emptyList())
            val paymentMethodId = resolvePaymentMethodId("online", paymentMethods)

            val itemInputs = items.map { item ->
                TransactionItemInput(
                    productId = item.product.id,
                    qty = item.quantity
                )
            }

            val request = MidtransPaymentRequest(
                paymentMethodId = paymentMethodId,
                items = itemInputs,
                discount = discount,
                tax = tax
            )

val response = RetrofitClient.instance.createMidtransPayment(request)
            if (response.isSuccessful) {
                val body = response.body()
                val data = body?.data
                var paymentUrl = data?.effectivePaymentUrl

                // Jika URL tidak ditemukan dari DTO, gunakan endpoint raw
                // untuk mendapatkan body JSON mentah dan parse URL secara manual.
                // (backend mungkin menaruh URL di field lain / struktur bersarang)
                if (paymentUrl == null) {
                    try {
                        val rawResponse = RetrofitClient.instance.createMidtransPaymentRaw(request)
                        val rawJson = rawResponse.body()?.string()
                        Log.e("TransactionRepository", "Midtrans raw response: $rawJson")
                        paymentUrl = extractPaymentUrlFromJson(rawJson)
                    } catch (e: Exception) {
                        Log.e("TransactionRepository", "Gagal baca raw Midtrans response", e)
                    }
                }

                if (paymentUrl != null) {
                    val updatedData = (body?.data ?: com.umar.warunggo.data.api.MidtransPaymentData()).copy(
                        paymentUrl = paymentUrl
                    )
                    val finalResponse = (body ?: MidtransPaymentResponse(success = true)).copy(
                        data = updatedData
                    )
                    Result.success(finalResponse)
                } else {
                    Result.failure(Exception("Response tidak berisi payment URL"))
                }
            } else {
                val errorBody = response.errorBody()?.string()
                Log.e("TransactionRepository", "Midtrans payment gagal (${response.code()}): $errorBody")
                Result.failure(
                    Exception(extractBackendErrorMessage(errorBody) ?: "Gagal membuat pembayaran: ${response.code()}")
                )
            }
        } catch (e: Exception) {
            Result.failure(Exception(e.message ?: "Terjadi kesalahan: ${e.message}"))
        }
    }
}

