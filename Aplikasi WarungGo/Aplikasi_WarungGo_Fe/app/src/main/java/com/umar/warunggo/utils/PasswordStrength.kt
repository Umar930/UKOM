package com.umar.warunggo.utils

import androidx.compose.ui.graphics.Color

/**
 * Level kekuatan password yang dipakai di seluruh aplikasi (Android & Web).
 *
 * Aturan skor (5 poin):
 *  +1 panjang >= 8
 *  +1 panjang >= 12
 *  +1 mengandung huruf besar DAN huruf kecil
 *  +1 mengandung angka (0-9)
 *  +1 mengandung simbol/karakter spesial (selain huruf & angka)
 *
 * Pemetaan level:
 *  - Lemah  : panjang < 8 ATAU skor <= 2
 *  - Sedang : panjang >= 8 DAN skor 3 / 4
 *  - Tinggi : panjang >= 12 DAN skor == 5
 */
enum class PasswordStrength(val label: String, val color: Color, val progress: Float) {
    EMPTY("", Color.Transparent, 0f),
    WEAK("Lemah", Color(0xFFEF4444), 0.33f),
    MEDIUM("Sedang", Color(0xFFF59E0B), 0.66f),
    STRONG("Tinggi", Color(0xFF10B981), 1.0f);
}

/**
 * Ambang batas skor kekuatan password.
 * Dipakai bersama oleh Android dan direplikasi di JS (resources/views/components/password-strength.blade.php).
 */
object PasswordStrengthRules {
    const val MIN_LENGTH = 8
    const val STRONG_LENGTH = 12
    const val MAX_SCORE = 5
    const val WEAK_MAX_SCORE = 2
}

/**
 * Hitung skor kekuatan password (0..5) sesuai aturan di atas.
 */
fun calculatePasswordScore(password: String): Int {
    if (password.isEmpty()) return 0

    var score = 0

    if (password.length >= PasswordStrengthRules.MIN_LENGTH) score++
    if (password.length >= PasswordStrengthRules.STRONG_LENGTH) score++

    val hasUpper = password.any { it.isUpperCase() }
    val hasLower = password.any { it.isLowerCase() }
    if (hasUpper && hasLower) score++

    // Angka ASCII (0-9) agar konsisten dengan aturan Laravel `numbers()`
    if (password.any { it in '0'..'9' }) score++

    // Simbol / karakter spesial apa pun: bukan huruf dan bukan angka
    if (password.any { !it.isLetterOrDigit() }) score++

    return score
}

/**
 * Hitung level kekuatan password.
 *
 * Catatan: kondisi STRONG sengaja dievaluasi SEBELUM MEDIUM agar password panjang
 * dengan kombinasi lengkap (>=12 karakter + besar + kecil + angka + simbol) tidak
 * tertahan di level "Sedang".
 */
fun calculatePasswordStrength(password: String): PasswordStrength {
    if (password.isEmpty()) return PasswordStrength.EMPTY

    val score = calculatePasswordScore(password)
    val length = password.length

    return when {
        length < PasswordStrengthRules.MIN_LENGTH -> PasswordStrength.WEAK
        score <= PasswordStrengthRules.WEAK_MAX_SCORE -> PasswordStrength.WEAK
        length >= PasswordStrengthRules.STRONG_LENGTH && score == PasswordStrengthRules.MAX_SCORE ->
            PasswordStrength.STRONG
        else -> PasswordStrength.MEDIUM
    }
}
