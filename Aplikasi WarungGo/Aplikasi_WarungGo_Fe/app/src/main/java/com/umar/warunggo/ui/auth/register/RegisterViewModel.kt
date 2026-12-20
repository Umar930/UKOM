package com.umar.warunggo.ui.auth.register

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import com.umar.warunggo.utils.AuthValidator
import com.umar.warunggo.utils.calculatePasswordStrength

/**
 * ViewModel for Register screen.
 *
 * Alur: data diri (langkah 1) -> informasi warung (langkah 2) -> kirim OTP.
 * Register hanya untuk owner warung, sehingga role tidak lagi dipilih.
 */
class RegisterViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(RegisterUiState())
    val uiState: StateFlow<RegisterUiState> = _uiState.asStateFlow()

    // ===================== Langkah 1: data diri =====================

    fun onFullNameChanged(name: String) {
        _uiState.update {
            it.copy(
                fullName = name,
                fullNameError = validateFullName(name),
                generalError = null
            )
        }
        validateForm()
    }

    fun onEmailChanged(email: String) {
        _uiState.update {
            it.copy(
                email = email,
                emailError = validateEmail(email),
                generalError = null
            )
        }
        validateForm()
    }

    fun onPhoneNumberChanged(phone: String) {
        val cleanedPhone = phone.filter { it.isDigit() }
        _uiState.update {
            it.copy(
                phoneNumber = cleanedPhone,
                phoneNumberError = validatePhoneNumber(cleanedPhone),
                generalError = null
            )
        }
        validateForm()
    }

    fun onPasswordChanged(password: String) {
        _uiState.update {
            it.copy(
                password = password,
                passwordError = validatePassword(password),
                passwordStrength = calculatePasswordStrength(password),
                confirmPasswordError = if (it.confirmPassword.isNotEmpty()) {
                    validateConfirmPassword(password, it.confirmPassword)
                } else null,
                generalError = null
            )
        }
        validateForm()
    }

    fun onConfirmPasswordChanged(confirmPassword: String) {
        _uiState.update {
            it.copy(
                confirmPassword = confirmPassword,
                confirmPasswordError = validateConfirmPassword(it.password, confirmPassword),
                generalError = null
            )
        }
        validateForm()
    }

    fun onTogglePasswordVisibility() {
        _uiState.update { it.copy(isPasswordVisible = !it.isPasswordVisible) }
    }

    fun onToggleConfirmPasswordVisibility() {
        _uiState.update { it.copy(isConfirmPasswordVisible = !it.isConfirmPasswordVisible) }
    }

    fun onTermsAcceptedChanged(accepted: Boolean) {
        _uiState.update { it.copy(isTermsAccepted = accepted) }
        validateForm()
    }

    // ===================== Langkah 2: informasi warung =====================

    fun onStoreNameChanged(value: String) {
        _uiState.update {
            it.copy(
                storeName = value,
                storeNameError = validateStoreName(value),
                generalError = null
            )
        }
        validateForm()
    }

    fun onStoreAddressChanged(value: String) {
        _uiState.update { it.copy(storeAddress = value, generalError = null) }
    }

    fun onStorePhoneChanged(value: String) {
        val cleaned = value.filter { it.isDigit() }
        _uiState.update { it.copy(storePhone = cleaned, generalError = null) }
    }

    fun onStoreCategoryChanged(value: String) {
        _uiState.update { it.copy(storeCategory = value) }
    }

    fun onOperationalHoursChanged(value: String) {
        _uiState.update { it.copy(operationalHours = value) }
    }

    // ===================== Navigasi langkah =====================

    fun onNextStep() {
        validateForm()

        if (!_uiState.value.isDataDiriValid) {
            _uiState.update {
                it.copy(generalError = "Lengkapi data diri dan setujui Syarat & Ketentuan terlebih dahulu.")
            }
            return
        }

        _uiState.update { it.copy(currentStep = 2, generalError = null) }
    }

    fun onPreviousStep() {
        _uiState.update { it.copy(currentStep = 1, generalError = null) }
    }

    // ===================== Captcha & submit =====================

    fun onCaptchaTokenChanged(token: String?) {
        _uiState.update {
            it.copy(
                captchaToken = token,
                captchaError = null,
                generalError = null
            )
        }
    }

    /**
     * Token captcha hanya bisa dipakai sekali, jadi widget direset setiap gagal submit.
     */
    private fun resetCaptcha(message: String? = null) {
        _uiState.update {
            it.copy(
                captchaToken = null,
                captchaResetKey = it.captchaResetKey + 1,
                captchaError = message
            )
        }
    }

    fun onRegisterClick(onSuccess: (email: String) -> Unit) {
        validateForm()

        if (!_uiState.value.isStoreValid) {
            _uiState.update {
                it.copy(generalError = "Nama warung wajib diisi.")
            }
            return
        }

        val captchaToken = _uiState.value.captchaToken
        if (captchaToken.isNullOrBlank()) {
            _uiState.update {
                it.copy(captchaError = "Silakan centang verifikasi \"Saya bukan robot\" terlebih dahulu.")
            }
            return
        }

        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, generalError = null, captchaError = null) }

            try {
                val state = _uiState.value

                val request = com.umar.warunggo.data.model.RegisterRequest(
                    name = state.fullName,
                    email = state.email,
                    password = state.password,
                    passwordConfirmation = state.confirmPassword,
                    phone = state.phoneNumber,
                    storeName = state.storeName.trim(),
                    storeAddress = state.storeAddress.takeIf { it.isNotBlank() },
                    storePhone = state.storePhone.takeIf { it.isNotBlank() },
                    storeCategory = state.storeCategory,
                    operationalHours = state.operationalHours,
                    captchaToken = captchaToken
                )

                val response = com.umar.warunggo.data.api.RetrofitClient.instance.register(request)

                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.update { it.copy(isLoading = false) }
                    onSuccess(_uiState.value.email)
                } else {
                    val errorJson = response.errorBody()?.string()
                    val errorMsg = try {
                        val jsonObject = org.json.JSONObject(errorJson ?: "")
                        jsonObject.getString("message")
                    } catch (e: Exception) {
                        response.body()?.message ?: "Gagal melakukan registrasi"
                    }

                    // Captcha sudah terpakai -> minta user centang ulang
                    resetCaptcha()

                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            generalError = errorMsg
                        )
                    }
                }
            } catch (e: Exception) {
                resetCaptcha()
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        generalError = "Terjadi kesalahan koneksi: ${e.message}"
                    )
                }
            }
        }
    }

    // ===================== Validasi =====================

    private fun validateFullName(name: String): String? {
        return when {
            name.isEmpty() -> "Nama lengkap tidak boleh kosong"
            else -> null
        }
    }

    private fun validateEmail(email: String): String? {
        return when {
            email.isEmpty() -> "Email tidak boleh kosong"
            else -> null
        }
    }

    private fun validatePhoneNumber(phone: String): String? {
        return when {
            phone.isEmpty() -> "Nomor telepon tidak boleh kosong"
            else -> null
        }
    }

    private fun validatePassword(password: String): String? {
        return AuthValidator.validatePassword(password)
    }

    private fun validateConfirmPassword(password: String, confirmPassword: String): String? {
        return AuthValidator.validateConfirmPassword(password, confirmPassword)
    }

    private fun validateStoreName(name: String): String? {
        return when {
            name.isBlank() -> "Nama warung wajib diisi"
            else -> null
        }
    }

    /**
     * Hitung ulang status validasi tiap langkah.
     */
    private fun validateForm() {
        val state = _uiState.value

        val dataDiriValid = state.fullNameError == null &&
            state.emailError == null &&
            state.phoneNumberError == null &&
            state.passwordError == null &&
            state.confirmPasswordError == null &&
            state.fullName.isNotEmpty() &&
            state.email.isNotEmpty() &&
            state.phoneNumber.isNotEmpty() &&
            state.password.isNotEmpty() &&
            state.confirmPassword.isNotEmpty() &&
            state.isTermsAccepted

        val storeValid = state.storeName.isNotBlank()

        _uiState.update {
            it.copy(
                isDataDiriValid = dataDiriValid,
                isStoreValid = storeValid
            )
        }
    }

    fun clearError() {
        _uiState.update { it.copy(generalError = null) }
    }
}
