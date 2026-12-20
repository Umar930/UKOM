package com.umar.warunggo.utils

/**
 * Validator autentikasi terpusat.
 *
 * Satu sumber kebenaran untuk aturan password di sisi Android:
 *  - Minimal 8 karakter
 *  - Mengandung huruf besar, huruf kecil, dan angka
 *  - Konfirmasi password harus sama
 *  - Password baru tidak boleh sama dengan password lama (ubah password)
 *
 * Aturan yang sama diterapkan di backend Laravel
 * (Password::min(8)->mixedCase()->numbers(), 'confirmed', 'different:current_password', Hash::check).
 */
object AuthValidator {

    const val MSG_PASSWORD_EMPTY = "Password tidak boleh kosong"
    const val MSG_PASSWORD_TOO_SHORT = "Password minimal 8 karakter"
    const val MSG_PASSWORD_WEAK_CHARSET =
        "Password harus mengandung huruf besar, huruf kecil, dan angka"
    const val MSG_CONFIRM_EMPTY = "Konfirmasi password tidak boleh kosong"
    const val MSG_CONFIRM_MISMATCH = "Password dan konfirmasi tidak cocok"
    const val MSG_PASSWORD_REUSED = "Password baru tidak boleh sama dengan password lama"

    /**
     * Validasi syarat minimum password baru.
     * @return pesan error, atau null jika valid
     */
    fun validatePassword(password: String): String? {
        if (password.isEmpty()) return MSG_PASSWORD_EMPTY
        if (password.length < PasswordStrengthRules.MIN_LENGTH) return MSG_PASSWORD_TOO_SHORT

        val hasUpper = password.any { it.isUpperCase() }
        val hasLower = password.any { it.isLowerCase() }
        val hasDigit = password.any { it in '0'..'9' }

        if (!hasUpper || !hasLower || !hasDigit) return MSG_PASSWORD_WEAK_CHARSET

        return null
    }

    /**
     * Validasi kecocokan password dengan konfirmasinya.
     */
    fun validateConfirmPassword(password: String, confirm: String): String? {
        if (confirm.isEmpty()) return MSG_CONFIRM_EMPTY
        if (password != confirm) return MSG_CONFIRM_MISMATCH
        return null
    }

    /**
     * Validasi anti-reuse: password baru tidak boleh sama dengan password lama.
     * Dipakai real-time di ViewModel dan diulang saat submit.
     */
    fun validateNewPasswordNotSameAsOld(oldPassword: String, newPassword: String): String? {
        if (oldPassword.isNotEmpty() && newPassword.isNotEmpty() && oldPassword == newPassword) {
            return MSG_PASSWORD_REUSED
        }
        return null
    }
}
