package com.umar.warunggo.ui.profile

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.repository.ProfileRepository
import com.umar.warunggo.utils.AuthValidator
import com.umar.warunggo.utils.calculatePasswordStrength
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

class ChangePasswordViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(ChangePasswordUiState())
    val uiState: StateFlow<ChangePasswordUiState> = _uiState.asStateFlow()

    fun updateCurrentPassword(password: String) {
        _uiState.update { state ->
            state.copy(
                currentPassword = password,
                currentPasswordError = if (password.isEmpty()) {
                    "Password saat ini tidak boleh kosong"
                } else {
                    null
                },
                // Anti-reuse real-time: cek ulang saat password lama atau baru berubah
                newPasswordError = validateNewPassword(
                    oldPassword = password,
                    newPassword = state.newPassword
                ),
                errorMessage = null
            )
        }
    }

    fun updateNewPassword(password: String) {
        _uiState.update { state ->
            state.copy(
                newPassword = password,
                newPasswordError = validateNewPassword(
                    oldPassword = state.currentPassword,
                    newPassword = password
                ),
                // Konfirmasi ikut divalidasi ulang bila password baru berubah
                confirmPasswordError = if (state.confirmPassword.isNotEmpty()) {
                    AuthValidator.validateConfirmPassword(password, state.confirmPassword)
                } else {
                    null
                },
                newPasswordStrength = calculatePasswordStrength(password),
                errorMessage = null
            )
        }
    }

    fun updateConfirmPassword(password: String) {
        _uiState.update { state ->
            state.copy(
                confirmPassword = password,
                confirmPasswordError = if (password.isEmpty()) {
                    AuthValidator.MSG_CONFIRM_EMPTY
                } else {
                    AuthValidator.validateConfirmPassword(state.newPassword, password)
                },
                errorMessage = null
            )
        }
    }

    /**
     * Validasi password baru: syarat minimum + tidak sama dengan password lama.
     * Urutan: syarat minimum dulu, baru anti-reuse (pesan anti-reuse diprioritaskan
     * hanya bila password baru sudah memenuhi syarat minimum).
     */
    private fun validateNewPassword(oldPassword: String, newPassword: String): String? {
        if (newPassword.isEmpty()) return AuthValidator.MSG_PASSWORD_EMPTY

        val reuseError = AuthValidator.validateNewPasswordNotSameAsOld(oldPassword, newPassword)
        val policyError = AuthValidator.validatePassword(newPassword)

        return reuseError ?: policyError
    }

    fun toggleCurrentPasswordVisibility() {
        _uiState.update { it.copy(isCurrentPasswordVisible = !it.isCurrentPasswordVisible) }
    }

    fun toggleNewPasswordVisibility() {
        _uiState.update { it.copy(isNewPasswordVisible = !it.isNewPasswordVisible) }
    }

    fun toggleConfirmPasswordVisibility() {
        _uiState.update { it.copy(isConfirmPasswordVisible = !it.isConfirmPasswordVisible) }
    }

    fun changePassword() {
        val state = _uiState.value

        // Validasi ulang sisi klien sebelum request (redundan dengan real-time, tapi aman)
        val currentError = if (state.currentPassword.isEmpty()) {
            "Password saat ini tidak boleh kosong"
        } else {
            null
        }
        val newError = validateNewPassword(state.currentPassword, state.newPassword)
        val confirmError = AuthValidator.validateConfirmPassword(state.newPassword, state.confirmPassword)

        if (currentError != null || newError != null || confirmError != null) {
            _uiState.update {
                it.copy(
                    currentPasswordError = currentError,
                    newPasswordError = newError,
                    confirmPasswordError = confirmError,
                    errorMessage = currentError ?: newError ?: confirmError
                )
            }
            return
        }

        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }

            try {
                val result = ProfileRepository.updatePassword(
                    currentPassword = state.currentPassword,
                    newPassword = state.newPassword,
                    confirmPassword = state.confirmPassword
                )

                result.onSuccess {
                    _uiState.update { it.copy(isLoading = false, isSuccess = true) }
                }.onFailure { exception ->
                    // Pesan error sudah diparse dari response Laravel (422/400)
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = exception.message ?: "Gagal mengubah password"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = e.message ?: "Terjadi kesalahan sistem"
                    )
                }
            }
        }
    }

    fun clearError() {
        _uiState.update { it.copy(errorMessage = null) }
    }
}
