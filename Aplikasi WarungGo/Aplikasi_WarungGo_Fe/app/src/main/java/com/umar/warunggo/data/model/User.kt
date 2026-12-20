package com.umar.warunggo.data.model

import com.google.gson.annotations.SerializedName

/**
 * User Role enum - sesuai backend
 */
enum class UserRole(val displayName: String) {
    @SerializedName("owner", alternate = ["OWNER", "Owner"])
    OWNER("Owner"),

    @SerializedName("kasir", alternate = ["KASIR", "Kasir"])
    KASIR("Kasir"),
}

/**
 * User data model - sesuai backend
 */
data class User(
    val id: Int? = null,
    val name: String? = null,
    val email: String? = null,
    val role: UserRole? = UserRole.OWNER,
    val phone: String? = null,
    val storeId: Int? = null,

    @SerializedName("store_name")
    val storeName: String? = null,

    @SerializedName("store")
    val storeInfo: StoreInfo? = null,

    @SerializedName("profile_photo")
    val profilePhoto: String? = null,

    val avatarUrl: String? = null,
    val isActive: Boolean = true,
    val createdAt: String? = null,
    val updatedAt: String? = null
) {
    /**
     * Check if user has access to specific feature
     */
    fun hasAccess(feature: Feature): Boolean {
        return when (feature) {
            Feature.DASHBOARD -> true
            Feature.TRANSACTION -> true
            Feature.PRODUCT_VIEW -> true
            Feature.PRODUCT_CRUD -> role in listOf(UserRole.OWNER, UserRole.KASIR)
            Feature.EXPENSE -> role == UserRole.OWNER
            Feature.REPORT -> role == UserRole.OWNER
            Feature.NOTIFICATION -> true
            Feature.PROFILE -> true
        }
    }
    
    /**
     * Check if user is owner
     */
    val isOwner: Boolean get() = role == UserRole.OWNER

    
    /**
     * Check if user is kasir
     */
    val isKasir: Boolean get() = role == UserRole.KASIR
}

/**
 * Features enum for role-based access control
 */
enum class Feature {
    DASHBOARD,
    TRANSACTION,
    PRODUCT_VIEW,
    PRODUCT_CRUD,
    EXPENSE,
    REPORT,
    NOTIFICATION,
    PROFILE
}

/**
 * Login request model
 */
data class LoginRequest(
    val email: String,
    val password: String,
    val role: String? = null,
    // Token Google reCAPTCHA dari widget captcha (wajib diverifikasi backend)
    @SerializedName("captcha_token") val captchaToken: String? = null
)

/**
 * Login response model
 */
data class LoginResponse(
    val success: Boolean,
    val message: String,
    val data: LoginResponseData? = null
) {
    val token: String? get() = data?.token
    val user: User? get() = data?.user
    val role: String? get() = data?.role
}

/**
 * Login response payload from backend
 */
data class LoginResponseData(
    val user: User? = null,
    val role: String? = null,
    val token: String? = null,
    val token_type: String? = null,
    // Info warung tempat user bernaung (dipakai untuk nama di struk).
    val store: StoreInfo? = null,
    @SerializedName("store_id") val storeId: Int? = null
)

/**
 * Register request model.
 *
 * Register hanya untuk owner warung, jadi role tidak lagi dikirim dari
 * aplikasi. Data warung dikirim sekaligus pada langkah "Informasi Warung".
 */
data class RegisterRequest(
    @SerializedName("name")val name: String,
    @SerializedName("email")val email: String,
    @SerializedName("password")val password: String,
    @SerializedName("password_confirmation")val passwordConfirmation: String,
    @SerializedName("phone")val phone: String,

    @SerializedName("store_name")
    val storeName: String? = null,

    @SerializedName("store_address")
    val storeAddress: String? = null,

    @SerializedName("store_phone")
    val storePhone: String? = null,

    @SerializedName("store_category")
    val storeCategory: String? = null,

    @SerializedName("operational_hours")
    val operationalHours: String? = null,

    // Token Google reCAPTCHA dari widget captcha (wajib diverifikasi backend)
    @SerializedName("captcha_token")
    val captchaToken: String? = null
)

/**
 * Store info model - compatible with ProfileData
 */
data class StoreInfo(
    val id: Int = 0,
    val name: String = "",

    @SerializedName("owner_id")
    val ownerId: Int? = null,

    @SerializedName("store_name")
    val storeName: String? = null,

    @SerializedName("address")
    val address: String? = null,

    @SerializedName("phone")
    val phone: String? = null,

    val email: String? = null,
    val logoUrl: String? = null,

    @SerializedName("category")
    val category: String? = null,

    @SerializedName("operational_hours")
    val operationalHours: String? = null,

    val isActive: Boolean = true
){
    fun getDisplayName(): String = storeName?.takeIf { it.isNotBlank() } ?: "-"
    fun getDisplayAddress(): String = address?.takeIf { it.isNotBlank() } ?: "-"
    fun getDisplayPhone(): String = phone?.takeIf { it.isNotBlank() } ?: "-"
    fun getDisplayCategory(): String = category?.takeIf { it.isNotBlank() } ?: "-"
    fun getDisplayHours(): String = operationalHours?.takeIf { it.isNotBlank() } ?: "-"
}




