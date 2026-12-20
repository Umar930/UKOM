package com.umar.warunggo.ui.profile

import android.content.Context
import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.BusinessSummary
import com.umar.warunggo.data.model.ProfileData
import com.umar.warunggo.data.model.StoreInfo
import com.umar.warunggo.data.model.UserRole
import com.umar.warunggo.data.session.SessionManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import java.io.File
import com.umar.warunggo.data.api.ApiService
import android.util.Log
import com.umar.warunggo.data.api.UpdateProfileRequest
import coil.imageLoader
import com.umar.warunggo.data.model.User

/**
 * ViewModel for Profile screen
 * Manages profile data and business summary
 * Integrated with SessionManager
 */

data class EditProfileFormState(
    val name: String = "",
    val email: String = "",
    val phone: String = "",
    val isLoading: Boolean = false,
    val isSuccess: Boolean = false,
    val errorMessage: String? = null
)
class ProfileViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(ProfileUiState())
    val uiState: StateFlow<ProfileUiState> = _uiState.asStateFlow()

    init {
        // Tampilkan data profil dari sesi lebih dulu supaya layar profil tidak
        // menampilkan indikator loading setiap kali dibuka kembali.
        SessionManager.currentUser.value?.let { sessionUser ->
            _uiState.update {
                it.copy(
                    isLoading = false,
                    profileData = sessionUser.toProfileData()
                )
            }
        }
        loadProfileData(silent = true)
    }

    private fun User.toProfileData(): ProfileData {
        return ProfileData(
            id = id?.toString() ?: "",
            fullName = name ?: "Pengguna",
            email = email ?: "-",
            phone = phone ?: "-",
            role = role ?: UserRole.KASIR,
            avatarUrl = avatarUrl ?: profilePhoto,
            joinDate = System.currentTimeMillis() - (30L * 24 * 60 * 60 * 1000),
            lastLogin = System.currentTimeMillis() - (2L * 60 * 60 * 1000),
            storeInfo = storeInfo ?: StoreInfo(
                storeName = storeName ?: "-",
                address = "-",
                phone = phone ?: "-",
                category = "-",
                operationalHours = "-",
                isActive = isActive
            )
        )
    }

    /**
     * Load profile data from SessionManager and repository.
     * When [silent] is true the full-screen loading indicator stays hidden so
     * returning to this screen does not look like a reload.
     */
    fun loadProfileData(silent: Boolean = false) {
        viewModelScope.launch {
            if (silent) {
                _uiState.update { it.copy(error = null) }
            } else {
                _uiState.update { it.copy(isLoading = true, error = null) }
            }

            try {
                val profileResponse = RetrofitClient.instance.getProfile()
                val storeResponse = RetrofitClient.instance.getStore()

                // 1. Ambil Store dari API getStore() jika ada
                var fetchedStoreInfo: StoreInfo? = if (storeResponse.isSuccessful) {
                    storeResponse.body()?.data
                } else null

                if (profileResponse.isSuccessful && profileResponse.body()?.data != null) {
                    val apiUser: User = profileResponse.body()!!.data!!

                    // 2. Hirarki fallback data toko yang kuat:
                    // API Store -> API Profile storeInfo -> Current Session storeInfo -> Default Kosong
                    val finalStoreInfo = fetchedStoreInfo
                        ?: apiUser.storeInfo
                        ?: SessionManager.currentUser.value?.storeInfo
                        ?: StoreInfo(
                            storeName = "-",
                            address = "-",
                            phone = "-",
                            category = "-",
                            operationalHours = "-",
                            isActive = false
                        )

                    val avatarPath = apiUser.avatarUrl ?: apiUser.profilePhoto

                    val profile = ProfileData(
                        id = apiUser.id.toString(),
                        fullName = apiUser.name ?: "Pengguna",
                        email = apiUser.email ?: "-",
                        phone = apiUser.phone ?: "-",
                        role = apiUser.role ?: UserRole.KASIR,
                        avatarUrl = avatarPath,
                        joinDate = System.currentTimeMillis() - (30L * 24 * 60 * 60 * 1000),
                        lastLogin = System.currentTimeMillis() - (2L * 60 * 60 * 1000),
                        storeInfo = finalStoreInfo
                    )

                    // Sync ke SessionManager dengan storeInfo terbaru
                    SessionManager.token.value?.let { token ->
                        val updatedUserForSession = apiUser.copy(
                            avatarUrl = avatarPath,
                            storeInfo = finalStoreInfo
                        )
                        SessionManager.setSession(updatedUserForSession, token)
                    }

                    // Fetch data ringkasan bisnis
                    val dashboardSummaryResponse = RetrofitClient.instance.getDashboardSummary()
                    val productCountResponse = RetrofitClient.instance.getProducts(perPage = 1)

                    val businessSummary = if (dashboardSummaryResponse.isSuccessful && dashboardSummaryResponse.body()?.data != null) {
                        val summaryDto = dashboardSummaryResponse.body()!!.data!!
                        val totalProducts = productCountResponse.body()?.data?.total ?: 0
                        BusinessSummary(
                            totalProducts = totalProducts,
                            // Statistik profil memakai data BULAN BERJALAN dari backend
                            totalTransactions = summaryDto.monthTransactions,
                            monthlyRevenue = summaryDto.monthSales,
                            monthlyProfit = summaryDto.monthProfit
                        )
                    } else null

                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            profileData = profile,
                            businessSummary = businessSummary
                        )
                    }

                } else {
                    // Fallback jika profileResponse gagal tetapi session masih ada
                    val currentUser = SessionManager.currentUser.value
                    if (currentUser != null) {
                        val profile = ProfileData(
                            id = currentUser.id.toString(),
                            fullName = currentUser.name ?: "Pengguna",
                            email = currentUser.email ?: "-",
                            phone = currentUser.phone ?: "-",
                            role = currentUser.role ?: UserRole.KASIR,
                            avatarUrl = currentUser.avatarUrl ?: currentUser.profilePhoto,
                            joinDate = System.currentTimeMillis() - (30L * 24 * 60 * 60 * 1000),
                            lastLogin = System.currentTimeMillis() - (2L * 60 * 60 * 1000),
                            storeInfo = fetchedStoreInfo ?: currentUser.storeInfo ?: StoreInfo()
                        )
                        _uiState.update { it.copy(isLoading = false, profileData = profile) }
                    } else {
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                error = "Gagal memuat profil dari server."
                            )
                        }
                    }
                }

            } catch (e: Exception) {
                Log.e("ProfileViewModel", "Error loading profile data", e)
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        error = "Gagal memuat data profil: ${e.message}"
                    )
                }
            }
        }
    }


    private val _editFormState = MutableStateFlow(EditProfileFormState())
    val editFormState: StateFlow<EditProfileFormState> = _editFormState.asStateFlow()

    // Fungsi Inisialisasi Data Form dari User Session
    fun initEditForm() {
        val currentUser = SessionManager.currentUser.value
        if (currentUser != null) {
            _editFormState.update {
                it.copy(
                    name = currentUser.name ?: "",
                    email = currentUser.email ?: "",
                    phone = currentUser.phone ?: "",
                    isSuccess = false,
                    errorMessage = null
                )
            }
        }
    }

    fun onNameChange(value: String) {
        _editFormState.update { it.copy(name = value) }
    }

    fun onEmailChange(value: String) {
        _editFormState.update { it.copy(email = value) }
    }

    fun onPhoneChange(value: String) {
        _editFormState.update { it.copy(phone = value) }
    }

    // Fungsi Kirim Update Profil ke Backend Laravel
    fun submitUpdateProfile() {
        val currentState = _editFormState.value

        // Validasi Sederhana
        if (currentState.name.isBlank() || currentState.email.isBlank()) {
            _editFormState.update { it.copy(errorMessage = "Nama dan Email wajib diisi.") }
            return
        }

        viewModelScope.launch {
            _editFormState.update { it.copy(isLoading = true, errorMessage = null) }

            try {
                val request = UpdateProfileRequest(
                    name = currentState.name.trim(),
                    email = currentState.email.trim(),
                    phone = currentState.phone.trim().ifEmpty { null }
                )

                val response = RetrofitClient.instance.updateProfile(request)

                if (response.isSuccessful && response.body()?.success == true) {
                    val updatedUserData = response.body()?.data
                    val currentSessionUser = SessionManager.currentUser.value
                    val currentToken = SessionManager.token.value

                    // Synchronize ke SessionManager
                    if (currentSessionUser != null && currentToken != null) {
                        val newUser = currentSessionUser.copy(
                            name = updatedUserData?.name ?: currentState.name,
                            email = updatedUserData?.email ?: currentState.email,
                            phone = updatedUserData?.phone ?: currentState.phone
                        )
                        SessionManager.setSession(newUser, currentToken)
                    }

                    _editFormState.update {
                        it.copy(isLoading = false, isSuccess = true)
                    }

                    // Reload profil utama
                    loadProfileData()
                } else {
                    val errorBody = response.errorBody()?.string()
                    _editFormState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = "Gagal memperbarui profil. ${response.message()}"
                        )
                    }
                    Log.e("ProfileViewModel", "Error update profile: $errorBody")
                }
            } catch (e: Exception) {
                _editFormState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = "Terjadi kesalahan: ${e.localizedMessage}"
                    )
                }
                Log.e("ProfileViewModel", "Exception update profile", e)
            }
        }
    }

    /**
     * Refresh profile data - dipanggil saat halaman profil kembali aktif (ON_RESUME)
     * agar data terbaru (termasuk avatar & info warung) langsung tampil
     */
    fun refreshProfileData() {
        loadProfileData(silent = true)
    }

    /**
     * Show logout confirmation dialog
     */
    fun showLogoutDialog() {
        _uiState.update { it.copy(showLogoutDialog = true) }
    }

    /**
     * Hide logout confirmation dialog
     */
    fun hideLogoutDialog() {
        _uiState.update { it.copy(showLogoutDialog = false) }
    }

    /**
     * Show image picker
     */
    fun showImagePicker() {
        _uiState.update { it.copy(showImagePicker = true) }
    }

    /**
     * Hide image picker
     */
    fun hideImagePicker() {
        _uiState.update { it.copy(showImagePicker = false) }
    }

    /**
     * Perform logout action - clear session
     */
    fun logout(context: Context) {
        viewModelScope.launch {
            try {
                val imageLoader = context.imageLoader
                imageLoader.diskCache?.clear()
                imageLoader.memoryCache?.clear()
            } catch (e: Exception) {
                Log.e("ProfileViewModel", "Error clearing Coil cache: ${e.message}")
            }

            SessionManager.clearSession()

            _uiState.update {
                ProfileUiState().copy(showLogoutDialog = false)
            }
        }
    }

    /**
     * Update profile avatar
     */
    /**
     * Update profile avatar
     */
    /**
     * Kompres & perkecil gambar sebelum diunggah.
     *
     * Foto kamera ponsel biasanya 3 - 8 MB, sedangkan batas upload PHP default
     * hanya 2 MB sehingga upload selalu gagal. Gambar diperkecil ke maksimal
     * 1024px dan dikompres JPEG 85% agar aman di bawah 1 MB.
     */
    private fun compressImageForUpload(context: Context, imageUri: Uri): MultipartBody.Part {
        val resolver = context.contentResolver

        // 1. Baca ukuran asli tanpa memuat seluruh bitmap (hindari OutOfMemory).
        val bounds = android.graphics.BitmapFactory.Options().apply { inJustDecodeBounds = true }
        resolver.openInputStream(imageUri)?.use { android.graphics.BitmapFactory.decodeStream(it, null, bounds) }

        val maxDim = 1024
        var sampleSize = 1
        while (bounds.outWidth / (sampleSize * 2) >= maxDim || bounds.outHeight / (sampleSize * 2) >= maxDim) {
            sampleSize *= 2
        }

        // 2. Decode dengan sample size, lalu skala ke maksimal 1024px.
        val decodeOptions = android.graphics.BitmapFactory.Options().apply { inSampleSize = sampleSize }
        val bitmap = resolver.openInputStream(imageUri)?.use {
            android.graphics.BitmapFactory.decodeStream(it, null, decodeOptions)
        } ?: throw IllegalArgumentException("File gambar tidak dapat dibaca")

        val longestSide = maxOf(bitmap.width, bitmap.height)
        val scaled = if (longestSide > maxDim) {
            val ratio = maxDim.toFloat() / longestSide
            android.graphics.Bitmap.createScaledBitmap(
                bitmap,
                (bitmap.width * ratio).toInt().coerceAtLeast(1),
                (bitmap.height * ratio).toInt().coerceAtLeast(1),
                true
            ).also { bitmap.recycle() }
        } else {
            bitmap
        }

        val tempFile = File(context.cacheDir, "profile_${System.currentTimeMillis()}.jpg")
        java.io.FileOutputStream(tempFile).use { output ->
            scaled.compress(android.graphics.Bitmap.CompressFormat.JPEG, 85, output)
        }
        scaled.recycle()

        val requestBody = tempFile.asRequestBody("image/jpeg".toMediaTypeOrNull())

        return MultipartBody.Part.createFormData("profile_photo", tempFile.name, requestBody)
    }

    /** Ambil pesan error asli dari backend (Laravel) saat upload gagal. */
    private fun parseUploadError(rawBody: String?): String? {
        if (rawBody.isNullOrBlank()) return null

        return try {
            val json = org.json.JSONObject(rawBody)
            val errors = json.optJSONObject("errors")
            val firstError = errors?.keys()?.asSequence()?.firstOrNull()?.let { key ->
                errors.optJSONArray(key)?.optString(0)
            }

            firstError?.takeIf { it.isNotBlank() } ?: json.optString("message").takeIf { it.isNotBlank() }
        } catch (e: Exception) {
            null
        }
    }

    fun updateAvatar(context: Context, imageUri: Uri) {
        viewModelScope.launch {
            try {
                _uiState.update { it.copy(isLoading = true) }

                val avatarPart = withContext(Dispatchers.IO) {
                    compressImageForUpload(context, imageUri)
                }

                val response = RetrofitClient.instance.updateProfilePhoto(avatarPart)

                if (response.isSuccessful) {
                    Log.d("ProfileViewModel", "Upload foto berhasil")

                    // Sembunyikan image picker
                    _uiState.update { it.copy(showImagePicker = false) }

                    // Muat ulang data profil langsung dari API agar ter-sync penuh
                    loadProfileData()
                } else {
                    val rawError = response.errorBody()?.string()
                    val message = parseUploadError(rawError) ?: "Gagal upload foto profil (kode ${response.code()})"

                    _uiState.update { it.copy(
                        isLoading = false,
                        error = message,
                        showImagePicker = false
                    ) }
                }
            } catch (e: Exception) {
                Log.e("ProfileViewModel", "Error upload avatar", e)
                _uiState.update { it.copy(
                    isLoading = false,
                    error = e.message ?: "Gagal mengunggah foto profil",
                    showImagePicker = false
                ) }
            }
        }
    }

    /**
     * Extract avatar URL dari response Laravel yang beragam
     */
    private fun extractAvatarUrl(data: Any?): String? {
        if (data == null) return null
        return when (data) {
            is String -> data
            is Map<*, *> -> {
                // Cari di dalam map user atau langsung di root data
                val userMap = data["user"] as? Map<*, *>
                (userMap?.get("profile_photo_url") as? String)
                    ?: (userMap?.get("profile_photo") as? String)
                    ?: (data["profile_photo_url"] as? String)
                    ?: (data["profile_photo"] as? String)
            }
            else -> null
        }
    }

    /**
     * Generate mock profile data for preview
     */
    private fun generateMockProfileData(): ProfileData {
        return ProfileData(
            id = "user_001",
            fullName = "Umar Ahmad Fauzi",
            email = "umar.fauzi@warunggo.com",
            phone = "08123456789",
            role = UserRole.OWNER,
            avatarUrl = null,
            joinDate = System.currentTimeMillis() - (30L * 24 * 60 * 60 * 1000), // 30 days ago
            lastLogin = System.currentTimeMillis() - (2L * 60 * 60 * 1000), // 2 hours ago
            storeInfo = StoreInfo(
                storeName = "Warung Berkah Jaya",
                address = "Jl. Merdeka No. 123, Bandung, Jawa Barat 40111",
                phone = "0227654321",
                category = "Toko Kelontong & Sembako",
                operationalHours = "07:00 - 22:00",
                isActive = true
            )
        )
    }

}
