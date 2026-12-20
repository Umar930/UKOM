package com.umar.warunggo.data.api

import com.google.gson.annotations.SerializedName
import com.umar.warunggo.data.model.BestSellerProduct
import com.umar.warunggo.data.model.LoginRequest
import com.umar.warunggo.data.model.LoginResponse
import com.umar.warunggo.data.model.LoginResponseData
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.RegisterRequest
import com.umar.warunggo.data.model.StoreInfo
import com.umar.warunggo.data.model.User
import com.umar.warunggo.data.model.GoogleLoginRequest
import com.umar.warunggo.data.model.UnitDto
import retrofit2.Response
import retrofit2.http.Field
import retrofit2.http.FormUrlEncoded
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.PATCH
import retrofit2.http.Part
import retrofit2.http.Path
import retrofit2.http.Query
import retrofit2.http.QueryMap
import retrofit2.http.PUT
import okhttp3.MultipartBody
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.toRequestBody


data class RegisterResponse(
    val success: Boolean,
    val message: String,
    val data: LoginResponseData? = null
)

data class RegisterOtpData(
    @SerializedName("email") val email: String? = null
)

data class VerifyOtpRequest(
    @SerializedName("email") val email: String,
    @SerializedName("otp_code") val otpCode: String
)

data class ForgotPasswordEmailRequest(
    val email: String,
    @SerializedName("captcha_token") val captchaToken: String? = null
)
data class ForgotPasswordVerifyOtpRequest(val email: String, val otp_code: String)
data class ForgotPasswordResetRequest(
    val email: String,
    val reset_token: String,
    val password: String,
    val password_confirmation: String
)

data class ResetTokenData(val email: String, val reset_token: String)
data class ResetTokenResponse(val success: Boolean, val message: String, val data: ResetTokenData?)
data class BasicApiResponse(val success: Boolean, val message: String)

/**
 * Request menambah staff (co-owner / kasir) dari menu Kelola Staff.
 * Field sama dengan form register bagian data diri + pilihan role.
 */
data class CreateStaffRequest(
    @SerializedName("name") val name: String,
    @SerializedName("email") val email: String,
    @SerializedName("password") val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    @SerializedName("role") val role: String,
    @SerializedName("phone") val phone: String? = null
)

data class UpdateStaffRequest(
    @SerializedName("name") val name: String? = null,
    @SerializedName("email") val email: String? = null,
    @SerializedName("role") val role: String? = null,
    @SerializedName("phone") val phone: String? = null
)

data class GoogleLoginRequest(
    val id_token: String,
    val role: String
)

/**
 * DTO untuk item transaksi (berisi product_id & qty sesuai backend)
 */
data class TransactionItemInput(
    @com.google.gson.annotations.SerializedName("product_id") val productId: String,
    @com.google.gson.annotations.SerializedName("qty") val qty: Double
)

data class UnitListResponse(
    val success: Boolean = true,
    val data: List<UnitDto> = emptyList()
)

/**
 * DTO request transaksi langsung (Tunai / Piutang) -> POST /transactions
 * Backend mengharapkan payment_method_id (integer) dan items[].qty
 */
data class DirectTransactionRequest(
    @com.google.gson.annotations.SerializedName("payment_method_id") val paymentMethodId: Int,
    @com.google.gson.annotations.SerializedName("items") val items: List<TransactionItemInput>,
    @com.google.gson.annotations.SerializedName("discount") val discount: Double? = 0.0,
    @com.google.gson.annotations.SerializedName("tax") val tax: Double? = 0.0,
    @com.google.gson.annotations.SerializedName("paid_amount") val paidAmount: Double? = null,
    @com.google.gson.annotations.SerializedName("customer_name") val customerName: String? = null
)

/**
 * DTO response transaksi langsung
 */
data class DirectTransactionResponse(
    val success: Boolean = false,
    val message: String = "",
    val data: DirectTransactionData? = null
)

/**
 * Payload data transaksi langsung.
 *
 * Catatan: field payment_method & payment_status bisa berupa String ATAU objek
 * (misal {"id":1,"name":"Tunai"}). Karena itu tipe-nya Any? agar Gson tidak
 * melempar IllegalStateException saat deserialisasi. Konten struk diambil dari
 * data transaksi lokal, jadi field ini tidak wajib dipakai untuk struk.
 */
data class DirectTransactionData(
    val id: Int? = null,
    @com.google.gson.annotations.SerializedName("invoice_code") val invoiceCode: String? = null,
    @com.google.gson.annotations.SerializedName("total_price") val totalPrice: Double = 0.0,
    @com.google.gson.annotations.SerializedName("payment_method") val paymentMethod: Any? = null,
    @com.google.gson.annotations.SerializedName("payment_status") val paymentStatus: Any? = null,
    @com.google.gson.annotations.SerializedName("transaction_date") val transactionDate: Any? = null
)

data class BackendBestSellerProductDto(
    val id: Any? = null,
    @SerializedName("name") val name: String? = null,
    @SerializedName("total_sold") val totalSold: Any? = null,
    @SerializedName("price") val price: Any? = null,
    @SerializedName("total_revenue") val totalRevenue: Any? = null,
    @SerializedName("image_url") val imageUrl: String? = null,
    @SerializedName("category") val category: String? = null,
    @SerializedName("unit") val unit: String? = null,
    @SerializedName("unit_symbol") val unitSymbol: String? = null
)

fun BackendBestSellerProductDto.toBestSellerProduct(): BestSellerProduct {
    val parsedPrice = when (price) {
        is Number -> price.toDouble()
        is String -> price.toDoubleOrNull() ?: 0.0
        else -> 0.0
    }

    // Qty bisa desimal untuk produk dengan satuan Kilogram/Liter.
    val parsedTotalSold = when (totalSold) {
        is Number -> totalSold.toDouble()
        is String -> totalSold.toDoubleOrNull() ?: 0.0
        else -> 0.0
    }

    val parsedId = when (id) {
        is Number -> id.toInt()
        is String -> id.toIntOrNull() ?: 0
        else -> 0
    }

    val parsedTotalRevenue = when (totalRevenue) {
        is Number -> totalRevenue.toDouble()
        is String -> totalRevenue.toDoubleOrNull() ?: 0.0
        else -> 0.0
    }

    return BestSellerProduct(
        id = parsedId,
        name = name.orEmpty(),
        totalSold = parsedTotalSold,
        price = parsedPrice,
        imageUrl = imageUrl,
        category = category.orEmpty(),
        totalRevenue = parsedTotalRevenue,
        unit = unit.orEmpty(),
        unitSymbol = unitSymbol.orEmpty()
    )
}

/**
 * DTO request pembayaran online Midtrans -> POST /payments/create
 */
data class MidtransPaymentRequest(
    @com.google.gson.annotations.SerializedName("payment_method_id") val paymentMethodId: Int,
    @com.google.gson.annotations.SerializedName("items") val items: List<TransactionItemInput>,
    @com.google.gson.annotations.SerializedName("discount") val discount: Double? = 0.0,
    @com.google.gson.annotations.SerializedName("tax") val tax: Double? = 0.0
)

/**
 * DTO response pembayaran online Midtrans
 */
data class MidtransPaymentResponse(
    val success: Boolean = false,
    val message: String = "",
    val data: MidtransPaymentData? = null
)

/**
 * Payload data Midtrans (snap token & payment url)
 */
data class MidtransPaymentData(
    val invoice: String? = null,
    @com.google.gson.annotations.SerializedName("snap_token") val snapToken: String? = null,
    @com.google.gson.annotations.SerializedName("payment_url") val paymentUrl: String? = null,
    @com.google.gson.annotations.SerializedName("snap_url") val snapUrl: String? = null,
    @com.google.gson.annotations.SerializedName("redirect_url") val redirectUrl: String? = null,
    @com.google.gson.annotations.SerializedName("token") val token: String? = null
) {
    /**
     * URL pembayaran yang bisa dipakai, mencoba berbagai field yang mungkin
     */
    val effectivePaymentUrl: String?
        get() = paymentUrl
            ?: snapUrl
            ?: redirectUrl
            ?: snapToken?.let { "https://app.sandbox.midtrans.com/snap/v2/vtweb/$it" }
}

/**
 * DTO untuk update store (menghindari Map<String, Any?> yang tidak didukung Retrofit)
 */
data class UpdateProfileRequest(
    @com.google.gson.annotations.SerializedName("name") val name: String,
    @com.google.gson.annotations.SerializedName("email") val email: String,
    @com.google.gson.annotations.SerializedName("phone") val phone: String?
)
data class UpdateStoreRequest(
    @com.google.gson.annotations.SerializedName("store_name") val storeName: String? = null,
    @com.google.gson.annotations.SerializedName("address") val address: String? = null,
    @com.google.gson.annotations.SerializedName("phone")val phone: String? = null,
    @com.google.gson.annotations.SerializedName("category")val category: String? = null,
    @com.google.gson.annotations.SerializedName("operational_hours") val operationalHours: String? = null,
    @com.google.gson.annotations.SerializedName("is_active") val isActive: Boolean? = null
)

/**
 * DTO metode pembayaran dari backend (GET /payment-methods)
 */
data class PaymentMethodDto(
    val id: Int = 0,
    @com.google.gson.annotations.SerializedName("payment_method_id") val paymentMethodId: Int = 0,
    val name: String? = null,
    @com.google.gson.annotations.SerializedName("method_name") val methodName: String? = null,
    @com.google.gson.annotations.SerializedName("payment_method_name") val paymentMethodName: String? = null,
    @com.google.gson.annotations.SerializedName("display_name") val displayName: String? = null,
    val code: String? = null,
    @com.google.gson.annotations.SerializedName("is_active") val isActive: Boolean = true
) {
    /**
     * ID metode pembayaran yang valid (mencoba berbagai field)
     */
    val resolvedId: Int
        get() = if (id > 0) id else paymentMethodId

    val resolvedName: String
        get() = name ?: methodName ?: paymentMethodName ?: displayName ?: code ?: ""
}

/**
 * Menyelesaikan ID metode pembayaran berdasarkan daftar dari backend.
 * Jika tidak cocok, fallback ke ID default (1 = Tunai, 2 = QRIS, dst).
 */
/**
 * Menyelesaikan ID metode pembayaran berdasarkan daftar dari backend.
 *
 * Pencocokan memakai kode (`code`) lebih dulu, lalu nama metode. Fallback
 * numerik di bawah hanya dipakai bila daftar metode dari backend kosong.
 */
fun resolvePaymentMethodId(
    method: String,
    paymentMethods: List<PaymentMethodDto> = emptyList()
): Int {
    val normalized = method.trim().lowercase()

    val validMethods = paymentMethods.filter { it.resolvedId > 0 }

    fun matches(method: PaymentMethodDto, code: String): Boolean =
        method.code?.trim()?.lowercase() == code

    fun nameHas(method: PaymentMethodDto, vararg keywords: String): Boolean {
        val name = method.resolvedName.trim().lowercase()
        return keywords.any { name.contains(it) }
    }

    val isCash = normalized.contains("cash") || normalized.contains("tunai")
    val isReceivable = normalized.contains("receivable") ||
        normalized.contains("credit") ||
        normalized.contains("piutang") ||
        normalized.contains("kasbon") ||
        normalized.contains("hutang")

    val matched = when {
        isReceivable ->
            validMethods.firstOrNull { matches(it, "receivable") || matches(it, "credit") }
                ?: validMethods.firstOrNull { nameHas(it, "piutang", "kasbon", "hutang", "kredit") }

        isCash ->
            validMethods.firstOrNull { matches(it, "cash") || matches(it, "tunai") }
                ?: validMethods.firstOrNull { nameHas(it, "cash", "tunai") }

        normalized.contains("qris") || normalized.contains("midtrans") || normalized.contains("online") ->
            validMethods.firstOrNull { matches(it, "qris") } ?: validMethods.firstOrNull { nameHas(it, "qris") }

        normalized.contains("transfer") ->
            validMethods.firstOrNull { matches(it, "transfer") } ?: validMethods.firstOrNull { nameHas(it, "transfer") }

        normalized.contains("debit") ->
            validMethods.firstOrNull { matches(it, "debit") } ?: validMethods.firstOrNull { nameHas(it, "debit") }

        else -> validMethods.firstOrNull { it.resolvedName.trim().lowercase() == normalized }
    }

    if (matched != null) return matched.resolvedId

    // Daftar metode dari backend kosong / tidak dikenal: pakai id legacy.
    if (validMethods.isNotEmpty()) {
        return validMethods.first().resolvedId
    }

    return when {
        isCash -> 1
        normalized.contains("qris") || normalized.contains("midtrans") || normalized.contains("online") -> 2
        normalized.contains("transfer") -> 3
        isReceivable -> 4
        normalized.contains("debit") -> 5
        normalized.contains("ewallet") || normalized.contains("e-wallet") -> 6
        else -> 1
    }
}

interface ApiService {
    // Auth
    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): Response<LoginResponse>

    @POST("auth/google")
    suspend fun googleLogin(
        @Body request: GoogleLoginRequest
    ): Response<LoginResponse>

    @POST("auth/register")
    suspend fun register(@Body request: RegisterRequest): Response<ApiResponse<RegisterOtpData>>

    @POST("auth/verify-otp")
    suspend fun verifyOtp(
        @Body request: VerifyOtpRequest
    ): Response<ApiResponse<LoginResponseData>>

    @POST("auth/logout")
    suspend fun logout(): Response<ApiResponse<Any>>

    @GET("auth/profile")
    suspend fun getProfile(): Response<ApiResponse<User>>

    @PUT("auth/profile")
    suspend fun updateProfile(@Body request: UpdateProfileRequest
    ): Response<ApiResponse<User>>

    @Multipart
    @POST("auth/profile/photo")
    suspend fun updateProfilePhoto(
        @Part profilePhoto: okhttp3.MultipartBody.Part
    ): Response<ApiResponse<Any>>

    @FormUrlEncoded
    @POST("auth/password")
    suspend fun updatePassword(
        @Field("current_password") currentPassword: String,
        @Field("password") password: String,
        @Field("password_confirmation") passwordConfirmation: String
    ): Response<ApiResponse<Any>>

    @POST("auth/forgot-password/send-otp")
    suspend fun sendForgotPasswordOtp(@Body request: ForgotPasswordEmailRequest): Response<BasicApiResponse>

    @POST("auth/forgot-password/verify-otp")
    suspend fun verifyForgotPasswordOtp(@Body request: ForgotPasswordVerifyOtpRequest): Response<ResetTokenResponse>

    @POST("auth/forgot-password/reset")
    suspend fun resetPasswordWithOtp(@Body request: ForgotPasswordResetRequest): Response<BasicApiResponse>

    // Kelola Staff (owner & co-owner)
    @GET("users")
    suspend fun getStaff(
        @Query("per_page") perPage: Int? = 100,
        @Query("search") search: String? = null
    ): Response<ApiResponse<PaginatedResponse<User>>>

    @POST("users")
    suspend fun createStaff(
        @Body request: CreateStaffRequest
    ): Response<ApiResponse<User>>

    @PUT("users/{id}")
    suspend fun updateStaff(
        @Path("id") id: String,
        @Body request: UpdateStaffRequest
    ): Response<ApiResponse<User>>

    @DELETE("users/{id}")
    suspend fun deleteStaff(@Path("id") id: String): Response<ApiResponse<Any>>

    // Dashboard
    @GET("dashboard/summary")
    suspend fun getDashboardSummary(): Response<ApiResponse<BackendDashboardSummaryDto>>

    // Categories
    @GET("categories")
    suspend fun getCategories(
        @Query("search") search: String? = null,
        @Query("all") all: Boolean? = null,
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendCategoryDto>>>

    @GET("categories/{categoryId}")
    suspend fun getCategory(@Path("categoryId") categoryId: String): Response<ApiResponse<BackendCategoryDto>>

    @POST("categories")
    suspend fun createCategory(@Body body: Map<String, Any?>): Response<ApiResponse<Any>>

    @PUT("categories/{categoryId}")
    suspend fun updateCategory(
        @Path("categoryId") categoryId: String,
        @Body body: Map<String, Any?>
    ): Response<ApiResponse<Any>>

    @DELETE("categories/{categoryId}")
    suspend fun deleteCategory(@Path("categoryId") categoryId: String): Response<ApiResponse<Any>>

    // Products

    @GET("products")
    suspend fun getProducts(
        @Query("search") search: String? = null,
        @Query("category_id") categoryId: String? = null,
        @Query("stock_status") stockStatus: String? = null,
        @Query("sort_by") sortBy: String? = null,
        @Query("sort_order") sortOrder: String? = null,
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendProductDto>>>

    @GET("products/low-stock")
    suspend fun getLowStockProducts(
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendProductDto>>>

    /**
     * Produk terlaris / paling sering dibeli (tombol Favorit di halaman transaksi).
     * Backend mengembalikan array produk terurut dari yang paling banyak terjual.
     */
    @GET("products/best-sellers")
    suspend fun getBestSellers(
        @Query("limit") limit: Int? = 20
    ): Response<ApiResponse<List<BackendProductDto>>>

    @GET("products/barcode")
    suspend fun getProductByBarcode(
        @Query("barcode") barcode: String
    ): Response<ApiResponse<BackendProductDto>>

    // Pastikan baris ini ada di dalam interface ApiService
    @GET("products/{id}")
    suspend fun getProduct(
        @Path("id") id: String
    ): Response<ApiResponse<BackendProductDto>>

    @Multipart
    @POST("products/{id}") // Gunakan POST dengan spoofing _method=PUT untuk Laravel
    suspend fun updateProductWithImage(
        @Path("id") id: String,
        @Part("name") name: RequestBody,
        @Part("price") price: RequestBody,
        @Part("cost_price") costPrice: RequestBody,
        @Part("stock") stock: RequestBody,
        @Part("category_id") categoryId: RequestBody,
        @Part("unit_id") unitId: RequestBody?,
        @Part image: MultipartBody.Part?,
        @Part("_method") method: RequestBody = "PUT".toRequestBody()
    ): Response<ApiResponse<BackendProductDto>>

    @Multipart
    @POST("products")
    suspend fun createProductWithImage(
        @Part("name") name: RequestBody,
        @Part("price") price: RequestBody,
        @Part("cost_price") costPrice: RequestBody,
        @Part("stock") stock: RequestBody,
        @Part("category_id") categoryId: RequestBody,
        @Part("unit_id") unitId: RequestBody?,
        @Part image: MultipartBody.Part?
    ): Response<ApiResponse<BackendProductDto>>

//    @PUT("products/{id}")
//    suspend fun updateProduct(@Path("id") id: String, @Body product: Product): Response<ApiResponse<BackendProductDto>>

    @DELETE("products/{id}")
    suspend fun deleteProduct(@Path("id") id: String): Response<ApiResponse<Any>>

    @GET("units")
    suspend fun getUnits(): Response<UnitListResponse>

    // Transactions
    @GET("transactions")
    suspend fun getTransactions(
        @Query("date_from") dateFrom: String? = null,
        @Query("date_to") dateTo: String? = null,
        @Query("date") date: String? = null,
        @Query("user_id") userId: String? = null,
        @Query("payment_method_id") paymentMethodId: String? = null,
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendRecentTransactionDto>>>

    @GET("transactions/today")
    suspend fun getTodayTransactions(
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendRecentTransactionDto>>>

    @GET("transactions/my")
    suspend fun getMyTransactions(
        @Query("per_page") perPage: Int? = null
    ): Response<ApiResponse<PaginatedResponse<BackendRecentTransactionDto>>>

    /**
     * Ambil detail transaksi berdasarkan kode invoice (dipakai untuk struk
     * setelah pembayaran online selesai).
     */
    @GET("transactions/invoice/{invoice}")
    suspend fun getTransactionByInvoice(
        @Path("invoice") invoice: String
    ): Response<ApiResponse<Any>>

@GET("transactions/{id}")
    suspend fun getTransaction(@Path("id") id: String): Response<ApiResponse<Any>>

    @POST("transactions")
    suspend fun submitTransaction(@Body transaction: Any): Response<ApiResponse<Any>>

    // Transaksi Langsung (Tunai / Piutang)
    @POST("transactions")
    suspend fun createDirectTransaction(
        @Body request: DirectTransactionRequest
    ): Response<DirectTransactionResponse>

    /** Lunasi transaksi piutang / kasbon. */
    @PATCH("transactions/{id}/settle")
    suspend fun settleTransaction(
        @Path("id") id: String
    ): Response<ApiResponse<Any>>

// Transaksi Online (Midtrans)
    @POST("payments/create")
    suspend fun createMidtransPayment(
        @Body request: MidtransPaymentRequest
    ): Response<MidtransPaymentResponse>

    // Transaksi Online (Midtrans) - versi raw body untuk parsing manual
    // (beberapa response backend tidak cocok dengan DTO, jadi perlu di-parse manual)
    @POST("payments/create")
    suspend fun createMidtransPaymentRaw(
        @Body request: MidtransPaymentRequest
    ): Response<okhttp3.ResponseBody>

    // Reports

    // Di dalam interface ApiService
    @GET("reports/index")
    suspend fun getBestSellerProducts(
        @Query("period") period: String? = null,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<ApiResponse<List<BackendBestSellerProductDto>>>

    @GET("reports/sales")
    suspend fun getSalesReport(
        @Query("period") period: String,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<ApiResponse<BackendSalesReportDto>>

    @GET("reports/expenses")
    suspend fun getExpenseReport(
        @Query("period") period: String,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<ApiResponse<BackendExpenseReportDto>>

    @GET("reports/profit")
    suspend fun getProfitReport(
        @Query("period") period: String,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<ApiResponse<BackendProfitReportDto>>

    // Store
    @GET("store")
    suspend fun getStore(): Response<ApiResponse<StoreInfo>>

    @POST("store")
    suspend fun createStore(@Body body: Map<String, Any?>): Response<ApiResponse<Any>>

    @PUT("store")
    suspend fun updateStore(@Body body: UpdateStoreRequest): Response<ApiResponse<Any>>

// Payment methods
    @GET("payment-methods")
    suspend fun getPaymentMethods(): Response<ApiResponse<List<PaymentMethodDto>>>

    @GET("payment-methods/{paymentMethodId}")
    suspend fun getPaymentMethod(@Path("paymentMethodId") paymentMethodId: String): Response<ApiResponse<Any>>

    @POST("payment-methods")
    suspend fun createPaymentMethod(@Body body: Map<String, Any?>): Response<ApiResponse<Any>>

    @PUT("payment-methods/{paymentMethodId}")
    suspend fun updatePaymentMethod(
        @Path("paymentMethodId") paymentMethodId: String,
        @Body body: Map<String, Any?>
    ): Response<ApiResponse<Any>>

    @DELETE("payment-methods/{paymentMethodId}")
    suspend fun deletePaymentMethod(@Path("paymentMethodId") paymentMethodId: String): Response<ApiResponse<Any>>

    // Payments
    @POST("payments/create")
    suspend fun createPayment(@Body body: Map<String, Any?>): Response<Any>

    @GET("payments/status/{invoice}")
    suspend fun getPaymentStatus(@Path("invoice") invoice: String): Response<Any>

    // Notifications
    @GET("notifications")
    suspend fun getNotifications(
        @Query("is_read") isRead: Boolean? = null,
        @Query("per_page") perPage: Int? = null,
        @Query("page") page: Int? = null,
        @Query("type") type: String? = null,
        @Query("date_from") dateFrom: String? = null,
        @Query("date_to") dateTo: String? = null,
        @Query("time_from") timeFrom: String? = null,
        @Query("time_to") timeTo: String? = null
    ): Response<ApiResponse<PaginatedResponse<BackendNotificationDto>>>

    @GET("notifications/unread-count")
    suspend fun getUnreadNotificationCount(): Response<ApiResponse<Map<String, Int>>>

    @PUT("notifications/read-all")
    suspend fun markAllNotificationsAsRead(): Response<ApiResponse<Any>>

    @PUT("notifications/{notificationId}/read")
    suspend fun markNotificationAsRead(@Path("notificationId") notificationId: String): Response<ApiResponse<Any>>

    @DELETE("notifications/{notificationId}")
    suspend fun deleteNotification(@Path("notificationId") notificationId: String): Response<ApiResponse<Any>>
}


