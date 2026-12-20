package com.umar.warunggo.ui.auth.register

import com.umar.warunggo.utils.PasswordStrength

/** Opsi kategori bisnis yang dipakai pada form informasi warung. */
val BUSINESS_CATEGORIES = listOf(
    "Toko Kelontong & Sembako",
    "Warung Kelontong & Sembako",
)

/** Opsi jam operasional warung. */
val OPERATIONAL_HOURS_OPTIONS = listOf(
    "06:00 - 18:00",
    "06:00 - 20:00",
    "07:00 - 18:00",
    "07:00 - 21:00",
    "07:00 - 22:00",
    "08:00 - 20:00",
    "08:00 - 22:00",
    "24 Jam"
)

/**
 * Immutable UI state for Register screen.
 *
 * Register terdiri dari 2 langkah:
 * 1. Data diri owner (tanpa pilihan role, karena register hanya untuk owner).
 * 2. Informasi warung (sama seperti form pada halaman profil).
 */
data class RegisterUiState(
    // ===== Langkah 1: data diri =====
    val fullName: String = "",
    val email: String = "",
    val phoneNumber: String = "",
    val password: String = "",
    val confirmPassword: String = "",
    val isPasswordVisible: Boolean = false,
    val isConfirmPasswordVisible: Boolean = false,
    val isTermsAccepted: Boolean = false,

    // ===== Langkah 2: informasi warung =====
    val storeName: String = "",
    val storeAddress: String = "",
    val storePhone: String = "",
    val storeCategory: String = BUSINESS_CATEGORIES.first(),
    val operationalHours: String = OPERATIONAL_HOURS_OPTIONS[3],

    // ===== Wizard =====
    val currentStep: Int = 1,

    val isLoading: Boolean = false,

    // Field errors
    val fullNameError: String? = null,
    val emailError: String? = null,
    val phoneNumberError: String? = null,
    val passwordError: String? = null,
    val confirmPasswordError: String? = null,
    val storeNameError: String? = null,
    val generalError: String? = null,

    // Password strength
    val passwordStrength: PasswordStrength = PasswordStrength.EMPTY,

    // Google reCAPTCHA
    val captchaToken: String? = null,
    val captchaResetKey: Int = 0,
    val captchaError: String? = null,

    // Form validation
    val isDataDiriValid: Boolean = false,
    val isStoreValid: Boolean = false
)
