package com.umar.warunggo.ui.auth.login

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Pin
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.data.api.*
import com.umar.warunggo.ui.components.AppTextField
import com.umar.warunggo.ui.components.PasswordField
import com.umar.warunggo.ui.components.PasswordStrengthIndicator
import com.umar.warunggo.ui.components.PrimaryButton
import com.umar.warunggo.ui.components.RecaptchaCheckbox
import com.umar.warunggo.utils.AuthValidator
import com.umar.warunggo.utils.calculatePasswordStrength
import com.umar.warunggo.utils.PasswordStrength
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class ForgotPasswordUiState(
    val step: Int = 1, // 1 = Email, 2 = OTP, 3 = Password Baru
    val email: String = "",
    val otpCode: String = "",
    val resetToken: String = "",
    val newPassword: String = "",
    val confirmPassword: String = "",
    val isNewPasswordVisible: Boolean = false,
    val isConfirmPasswordVisible: Boolean = false,
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    // Google reCAPTCHA (step 1 - kirim OTP ke email)
    val captchaToken: String? = null,
    val captchaResetKey: Int = 0,
    val captchaError: String? = null,
    val newPasswordError: String? = null,
    val confirmPasswordError: String? = null,
    val newPasswordStrength: PasswordStrength = PasswordStrength.EMPTY,
)

class ForgotPasswordViewModel : ViewModel() {
    private val _uiState = MutableStateFlow(ForgotPasswordUiState())
    val uiState = _uiState.asStateFlow()

    fun onEmailChanged(v: String) = _uiState.update { it.copy(email = v, errorMessage = null) }
    fun onOtpChanged(v: String) {
        if (v.length <= 6) _uiState.update { it.copy(otpCode = v.filter(Char::isDigit), errorMessage = null) }
    }
    fun onNewPasswordChanged(v: String) = _uiState.update {
        it.copy(
            newPassword = v,
            newPasswordError = validatePassword(v),
            confirmPasswordError = if (it.confirmPassword.isNotEmpty()) {
                validateConfirmPassword(v, it.confirmPassword)
            } else {
                null
            },
            newPasswordStrength = calculatePasswordStrength(v),
            errorMessage = null
        )
    }
    fun onConfirmPasswordChanged(v: String) = _uiState.update {
        it.copy(
            confirmPassword = v,
            newPasswordError = validatePassword(it.newPassword),
            confirmPasswordError = if (it.newPassword.isNotEmpty()) validateConfirmPassword(it.newPassword, v) else null,
            errorMessage = null
        )
    }
    fun toggleNewPasswordVisibility() = _uiState.update { it.copy(isNewPasswordVisible = !it.isNewPasswordVisible) }
    fun toggleConfirmPasswordVisibility() = _uiState.update { it.copy(isConfirmPasswordVisible = !it.isConfirmPasswordVisible) }

    /**
     * Handle perubahan token captcha Google reCAPTCHA.
     */
    fun onCaptchaTokenChanged(token: String?) {
        _uiState.update { it.copy(captchaToken = token, captchaError = null, errorMessage = null) }
    }

    /**
     * Token captcha hanya bisa dipakai sekali, jadi widget direset setiap gagal kirim OTP.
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
     * Kembali ke step 1 agar user bisa verifikasi captcha lagi sebelum minta OTP baru.
     */
    fun restartFromEmail() {
        _uiState.update {
            it.copy(
                step = 1,
                otpCode = "",
                errorMessage = null,
                captchaToken = null,
                captchaResetKey = it.captchaResetKey + 1,
                captchaError = null
            )
        }
    }

    fun sendOtp() {
        val email = _uiState.value.email.trim()
        if (email.isBlank()) {
            _uiState.update { it.copy(errorMessage = "Masukkan alamat email terlebih dahulu") }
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
            _uiState.update { it.copy(isLoading = true, errorMessage = null, captchaError = null) }
            try {
                val res = RetrofitClient.instance.sendForgotPasswordOtp(
                    ForgotPasswordEmailRequest(email = email, captchaToken = captchaToken)
                )
                if (res.isSuccessful && res.body()?.success == true) {
                    // Captcha sudah terpakai oleh backend; bersihkan token lokal
                    _uiState.update {
                        it.copy(isLoading = false, step = 2, captchaToken = null)
                    }
                } else {
                    val serverMessage = parseServerMessage(res.errorBody()?.string())
                    resetCaptcha()
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = serverMessage ?: res.body()?.message ?: "Email tidak ditemukan"
                        )
                    }
                }
            } catch (e: Exception) {
                resetCaptcha()
                _uiState.update { it.copy(isLoading = false, errorMessage = "Koneksi gagal: ${e.message}") }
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

    fun verifyOtp() {
        val state = _uiState.value
        if (state.otpCode.length != 6) {
            _uiState.update { it.copy(errorMessage = "Kode OTP harus 6 digit") }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            try {
                val res = RetrofitClient.instance.verifyForgotPasswordOtp(
                    ForgotPasswordVerifyOtpRequest(state.email.trim(), state.otpCode)
                )
                val body = res.body()
                if (res.isSuccessful && body?.success == true && body.data != null) {
                    _uiState.update {
                        it.copy(isLoading = false, resetToken = body.data.reset_token, step = 3)
                    }
                } else {
                    _uiState.update { it.copy(isLoading = false, errorMessage = body?.message ?: "Kode OTP tidak valid") }
                }
            } catch (e: Exception) {
                _uiState.update { it.copy(isLoading = false, errorMessage = "Koneksi gagal: ${e.message}") }
            }
        }
    }

    fun submitNewPassword(onResetSuccess: () -> Unit) {
        val state = _uiState.value
        val newPassError = validatePassword(state.newPassword)
        val confirmError = validateConfirmPassword(state.newPassword, state.confirmPassword)
        if (newPassError != null || confirmError != null) {
            _uiState.update { it.copy(
                newPasswordError = newPassError,
                confirmPasswordError = confirmError,
                errorMessage = newPassError ?: confirmError)
            }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            try {
                val res = RetrofitClient.instance.resetPasswordWithOtp(
                    ForgotPasswordResetRequest(
                        email = state.email.trim(),
                        reset_token = state.resetToken,
                        password = state.newPassword,
                        password_confirmation = state.confirmPassword
                    )
                )
                if (res.isSuccessful && res.body()?.success == true) {
                    _uiState.update { it.copy(isLoading = false) }
                    onResetSuccess()
                } else {
                    _uiState.update { it.copy(isLoading = false, errorMessage = res.body()?.message ?: "Gagal mengubah password") }
                }
            } catch (e: Exception) {
                _uiState.update { it.copy(isLoading = false, errorMessage = "Koneksi gagal: ${e.message}") }
            }
        }
    }

    private fun validatePassword(password: String): String? {
        return AuthValidator.validatePassword(password)
    }

    private fun validateConfirmPassword(password: String, confirmPassword: String): String? {
        return AuthValidator.validateConfirmPassword(password, confirmPassword)
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ForgotPasswordScreen(
    onNavigateBack: () -> Unit,
    onPasswordResetSuccess: () -> Unit,
    viewModel: ForgotPasswordViewModel = viewModel()
) {
    val state by viewModel.uiState.collectAsState()

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        when (state.step) {
                            1 -> "Lupa Password"
                            2 -> "Verifikasi OTP"
                            else -> "Buat Password Baru"
                        }
                    )
                },
                navigationIcon = {
                    IconButton(onClick = onNavigateBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = "Kembali")
                    }
                }
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(24.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            state.errorMessage?.let {
                Text(text = it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium)
            }

            when (state.step) {
                1 -> {
                    Text(
                        "Masukkan email yang terdaftar pada akun Anda untuk menerima kode OTP.",
                        style = MaterialTheme.typography.bodyMedium
                    )
                    AppTextField(
                        value = state.email,
                        onValueChange = viewModel::onEmailChanged,
                        label = "Email",
                        placeholder = "contoh@email.com",
                        leadingIcon = Icons.Filled.Email,
                        keyboardType = KeyboardType.Email,
                        imeAction = ImeAction.Done,
                        enabled = !state.isLoading
                    )
                    // Captcha Google reCAPTCHA (di bawah input email)
                    RecaptchaCheckbox(
                        resetKey = state.captchaResetKey,
                        enabled = !state.isLoading,
                        isError = state.captchaError != null,
                        action = com.google.android.recaptcha.RecaptchaAction.custom("forgot_password"),
                        onTokenChanged = viewModel::onCaptchaTokenChanged
                    )
                    PrimaryButton(
                        text = "Kirim Kode OTP",
                        onClick = viewModel::sendOtp,
                        isLoading = state.isLoading,
                        enabled = state.email.isNotBlank() && !state.isLoading,
                        modifier = Modifier.fillMaxWidth()
                    )
                }

                2 -> {
                    Text(
                        "Masukkan 6 digit kode OTP yang telah dikirim ke ${state.email}",
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Medium
                    )
                    AppTextField(
                        value = state.otpCode,
                        onValueChange = viewModel::onOtpChanged,
                        label = "Kode OTP (6 Digit)",
                        placeholder = "123456",
                        leadingIcon = Icons.Filled.Pin,
                        keyboardType = KeyboardType.NumberPassword,
                        imeAction = ImeAction.Done,
                        enabled = !state.isLoading
                    )
                    PrimaryButton(
                        text = "Verifikasi OTP",
                        onClick = viewModel::verifyOtp,
                        isLoading = state.isLoading,
                        enabled = state.otpCode.length == 6 && !state.isLoading,
                        modifier = Modifier.fillMaxWidth()
                    )
                    TextButton(
                        onClick = viewModel::restartFromEmail,
                        enabled = !state.isLoading,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Kirim Ulang Kode OTP")
                    }
                }

                3 -> {
                    Text(
                        "Silakan masukkan password baru untuk akun Anda.",
                        style = MaterialTheme.typography.bodyMedium
                    )
                    PasswordField(
                        value = state.newPassword,
                        onValueChange = viewModel::onNewPasswordChanged,
                        label = "Password Baru",
                        placeholder = "Minimal 8 karakter",
                        isPasswordVisible = state.isNewPasswordVisible,
                        onTogglePasswordVisibility = viewModel::toggleNewPasswordVisibility,
                        errorMessage = state.newPasswordError,
                        imeAction = ImeAction.Next,
                        enabled = !state.isLoading
                    )
                    // Password Strength Indicator
                    if (state.newPassword.isNotEmpty()) {
                        PasswordStrengthIndicator(password = state.newPassword)
                    }
                    PasswordField(
                        value = state.confirmPassword,
                        onValueChange = viewModel::onConfirmPasswordChanged,
                        label = "Konfirmasi Password Baru",
                        placeholder = "Ulangi password baru",
                        isPasswordVisible = state.isConfirmPasswordVisible,
                        onTogglePasswordVisibility = viewModel::toggleConfirmPasswordVisibility,
                        errorMessage = state.confirmPasswordError,
                        imeAction = ImeAction.Done,
                        enabled = !state.isLoading
                    )
                    PrimaryButton(
                        text = "Simpan Password Baru",
                        onClick = { viewModel.submitNewPassword(onPasswordResetSuccess) },
                        isLoading = state.isLoading,
                        enabled = AuthValidator.validatePassword(state.newPassword) == null &&
                                AuthValidator.validateConfirmPassword(state.newPassword, state.confirmPassword) == null,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
        }
    }
}