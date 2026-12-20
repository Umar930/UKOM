package com.umar.warunggo.ui.profile

import com.umar.warunggo.utils.PasswordStrength

data class ChangePasswordUiState(
    val currentPassword: String = "",
    val newPassword: String = "",
    val confirmPassword: String = "",
    val isCurrentPasswordVisible: Boolean = false,
    val isNewPasswordVisible: Boolean = false,
    val isConfirmPasswordVisible: Boolean = false,
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val isSuccess: Boolean = false,
    val newPasswordStrength: PasswordStrength = PasswordStrength.EMPTY,
    // Error per-field (validasi real-time)
    val currentPasswordError: String? = null,
    val newPasswordError: String? = null,
    val confirmPasswordError: String? = null
) {
    /**
     * Tombol Simpan hanya aktif bila semua field terisi dan lolos validasi
     * (termasuk aturan anti-reuse password lama).
     */
    val isFormValid: Boolean
        get() = currentPassword.isNotEmpty() &&
                newPassword.isNotEmpty() &&
                confirmPassword.isNotEmpty() &&
                currentPasswordError == null &&
                newPasswordError == null &&
                confirmPasswordError == null
}
