package com.umar.warunggo.ui.auth.login

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.session.SessionManager
import com.umar.warunggo.data.model.LoginResponseData
import com.umar.warunggo.data.model.User
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import com.umar.warunggo.data.model.GoogleLoginRequest

/**
 * ViewModel for Login screen
 * Handles business logic, validation, and state management
 * Integrated with ApiService and SessionManager
 */
class LoginViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(LoginUiState())
    val uiState: StateFlow<LoginUiState> = _uiState.asStateFlow()

    /**
     * Handle email text change with real-time validation
     */
    fun onEmailChanged(email: String) {
        _uiState.update { currentState ->
            currentState.copy(
                email = email,
                emailError = validateEmail(email),
                generalError = null
            )
        }
        validateForm()
    }
    
    /**
     * Handle password text change with real-time validation
     */
    fun onPasswordChanged(password: String) {
        _uiState.update { currentState ->
            currentState.copy(
                password = password,
                passwordError = validatePassword(password),
                generalError = null
            )
        }
        validateForm()
    }
    
    /**
     * Toggle password visibility
     */
    fun onTogglePasswordVisibility() {
        _uiState.update { it.copy(isPasswordVisible = !it.isPasswordVisible) }
    }
    
    /**
     * Handle perubahan token captcha Google reCAPTCHA.
     */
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
     * Tolak captcha setelah gagal submit: token captcha hanya bisa dipakai sekali,
     * jadi widget perlu dicentang ulang.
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

    /**
     * Handle login submit
     * Calls real API and sets session on success
     */
    fun onLoginClick(onSuccess: () -> Unit) {
        if (!_uiState.value.isFormValid) return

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
                val request = com.umar.warunggo.data.model.LoginRequest(
                    email = _uiState.value.email,
                    password = _uiState.value.password,
                    captchaToken = captchaToken
                )
                val response = com.umar.warunggo.data.api.RetrofitClient.instance.login(request)

                if (response.isSuccessful && response.body() != null) {
                    val loginResponse = response.body()!!
                    val loginData = loginResponse.data
                    val loggedInUser = loginData?.user
                    val authToken = loginData?.token

                    if (loginResponse.success && loggedInUser != null && authToken != null) {
                        SessionManager.setSession(loggedInUser.withStore(loginData), authToken)
                        _uiState.update { it.copy(isLoading = false) }
                        onSuccess()
                    } else {
                        resetCaptcha()
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                generalError = loginResponse.message ?: "Login gagal, silakan coba lagi."
                            )
                        }
                    }
                } else {
                    val errorString = response.errorBody()?.string() ?: ""

                    // Cek jika balasan dari server berbentuk HTML bukannya JSON
                    val isHtmlResponse = errorString.trim().startsWith("<") || errorString.contains("<html")
                    val serverMessage = parseServerMessage(errorString)

                    // Captcha hanya bisa dipakai sekali -> centang ulang setiap gagal
                    resetCaptcha()

                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            generalError = when {
                                isHtmlResponse ->
                                    "Gagal terhubung ke Server API (Format respon tidak valid)."
                                !serverMessage.isNullOrBlank() && response.code() == 422 -> serverMessage
                                response.code() == 401 -> "Email atau password salah"
                                else -> "Gagal Login (${response.code()}): $errorString"
                            }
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

    /**
     * Ambil pesan "message" dari body error JSON backend (jika ada).
     */
    private fun parseServerMessage(errorBody: String?): String? {
        if (errorBody.isNullOrBlank()) return null
        return try {
            org.json.JSONObject(errorBody).optString("message").takeIf { it.isNotBlank() }
        } catch (e: Exception) {
            null
        }
    }
    
    /**
     * Clear error message
     */
    fun clearError() {
        _uiState.update { it.copy(generalError = null) }
    }
    
    /**
     * Validate email format
     * Validasi minimal karena belum tersambung backend
     */
    private fun validateEmail(email: String): String? {
        return when {
            email.isEmpty() -> "Email tidak boleh kosong"
            else -> null
        }
    }
    
    /**
     * Validate password requirements
     * Validasi minimal karena belum tersambung backend
     */
    private fun validatePassword(password: String): String? {
        return when {
            password.isEmpty() -> "Password tidak boleh kosong"
            else -> null
        }
    }
    
    /**
     * Validate entire form
     */
    private fun validateForm() {
        val isValid = _uiState.value.emailError == null &&
                     _uiState.value.passwordError == null &&
                     _uiState.value.email.isNotEmpty() &&
                     _uiState.value.password.isNotEmpty()
        
        _uiState.update { it.copy(isFormValid = isValid) }
    }

    fun onGoogleLoginSuccess(idToken: String, onSuccess: () -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, generalError = null) }

            try {
                val request = GoogleLoginRequest(
                    idToken = idToken
                )

                val response = com.umar.warunggo.data.api.RetrofitClient.instance.googleLogin(request)

                if (response.isSuccessful && response.body() != null) {
                    val loginResponse = response.body()!!
                    val loginData = loginResponse.data
                    val loggedInUser = loginData?.user
                    val authToken = loginData?.token

                    if (loginResponse.success && loggedInUser != null && authToken != null) {
                        SessionManager.setSession(loggedInUser.withStore(loginData), authToken)
                        _uiState.update { it.copy(isLoading = false) }
                        onSuccess()
                    } else {
                        _uiState.update {
                            it.copy(
                                isLoading = false,
                                generalError = loginResponse.message ?: "Akun Google belum terdaftar. Silakan daftar terlebih dahulu atau hubungi admin."
                            )
                        }
                    }
                } else {
                    val errorString = response.errorBody()?.string() ?: ""
                    val message = if (response.code() == 404 || response.code() == 400 || errorString.contains("not registered", true) || errorString.contains("belum terdaftar", true)) {
                        "Akun Google belum terdaftar di database. Silakan lakukan registrasi manual atau hubungi admin."
                    } else {
                        "Gagal Login Google (${response.code()}): $errorString"
                    }
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            generalError = message
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        generalError = "Akun Google belum terdaftar atau koneksi gagal: ${e.message}"
                    )
                }
            }
        }
    }

    /**
     * Lengkapi data warung pada user hasil login.
     *
     * Backend mengirim info warung di luar objek user (khusus kasir/co-owner),
     * dipakai untuk menampilkan nama warung pada struk.
     */
    private fun User.withStore(data: LoginResponseData?): User {
        if (storeInfo != null || data?.store == null) return this
        return copy(storeInfo = data.store)
    }
}






