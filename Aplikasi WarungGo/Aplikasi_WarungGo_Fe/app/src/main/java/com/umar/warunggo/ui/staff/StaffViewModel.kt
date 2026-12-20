package com.umar.warunggo.ui.staff

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.umar.warunggo.data.api.CreateStaffRequest
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.model.User
import com.umar.warunggo.data.model.UserRole
import com.umar.warunggo.utils.AuthValidator
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import org.json.JSONObject

/** Pilihan role pada form tambah staff (owner = co-owner). */
val STAFF_ROLE_OPTIONS = listOf("Kasir", "Owner")

data class StaffUiState(
    val staff: List<User> = emptyList(),
    val isLoading: Boolean = false,
    val errorMessage: String? = null,

    // Form tambah staff
    val showForm: Boolean = false,
    val role: String = "Kasir",
    val fullName: String = "",
    val email: String = "",
    val phoneNumber: String = "",
    val password: String = "",
    val confirmPassword: String = "",
    val isPasswordVisible: Boolean = false,
    val isConfirmPasswordVisible: Boolean = false,
    val isSubmitting: Boolean = false,
    val fullNameError: String? = null,
    val emailError: String? = null,
    val passwordError: String? = null,
    val confirmPasswordError: String? = null,
    val formError: String? = null,

    // Hapus staff
    val staffToDelete: User? = null,
    val successMessage: String? = null
) {
    val isFormValid: Boolean
        get() = fullName.isNotBlank() &&
            email.isNotBlank() &&
            password.isNotBlank() &&
            confirmPassword.isNotBlank() &&
            fullNameError == null &&
            emailError == null &&
            passwordError == null &&
            confirmPasswordError == null
}

/**
 * ViewModel untuk halaman Kelola Staff (khusus owner).
 * Staff yang ditambahkan otomatis masuk ke warung owner tersebut.
 */
class StaffViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(StaffUiState())
    val uiState: StateFlow<StaffUiState> = _uiState.asStateFlow()

    init {
        loadStaff()
    }

    fun loadStaff() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }

            try {
                val response = RetrofitClient.instance.getStaff(perPage = 100)

                if (response.isSuccessful && response.body()?.success == true) {
                    val staff = response.body()?.data?.data.orEmpty()
                    _uiState.update { it.copy(isLoading = false, staff = staff) }
                } else {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = parseError(response.errorBody()?.string())
                                ?: "Gagal memuat daftar staff"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = "Terjadi kesalahan koneksi: ${e.message}"
                    )
                }
            }
        }
    }

    fun openForm() {
        _uiState.update {
            it.copy(
                showForm = true,
                role = "Kasir",
                fullName = "",
                email = "",
                phoneNumber = "",
                password = "",
                confirmPassword = "",
                fullNameError = null,
                emailError = null,
                passwordError = null,
                confirmPasswordError = null,
                formError = null
            )
        }
    }

    fun closeForm() {
        _uiState.update { it.copy(showForm = false, formError = null) }
    }

    fun onRoleChanged(role: String) {
        _uiState.update { it.copy(role = role, formError = null) }
    }

    fun onFullNameChanged(value: String) {
        _uiState.update {
            it.copy(
                fullName = value,
                fullNameError = if (value.isBlank()) "Nama lengkap tidak boleh kosong" else null,
                formError = null
            )
        }
    }

    fun onEmailChanged(value: String) {
        _uiState.update {
            it.copy(
                email = value,
                emailError = if (value.isBlank()) "Email tidak boleh kosong" else null,
                formError = null
            )
        }
    }

    fun onPhoneNumberChanged(value: String) {
        _uiState.update { it.copy(phoneNumber = value.filter { char -> char.isDigit() }) }
    }

    fun onPasswordChanged(value: String) {
        _uiState.update {
            it.copy(
                password = value,
                passwordError = AuthValidator.validatePassword(value),
                confirmPasswordError = if (it.confirmPassword.isNotEmpty()) {
                    AuthValidator.validateConfirmPassword(value, it.confirmPassword)
                } else null,
                formError = null
            )
        }
    }

    fun onConfirmPasswordChanged(value: String) {
        _uiState.update {
            it.copy(
                confirmPassword = value,
                confirmPasswordError = AuthValidator.validateConfirmPassword(it.password, value),
                formError = null
            )
        }
    }

    fun togglePasswordVisibility() {
        _uiState.update { it.copy(isPasswordVisible = !it.isPasswordVisible) }
    }

    fun toggleConfirmPasswordVisibility() {
        _uiState.update { it.copy(isConfirmPasswordVisible = !it.isConfirmPasswordVisible) }
    }

    fun submitStaff() {
        val state = _uiState.value

        if (!state.isFormValid) {
            _uiState.update { it.copy(formError = "Lengkapi seluruh data staff terlebih dahulu.") }
            return
        }

        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, formError = null) }

            try {
                val response = RetrofitClient.instance.createStaff(
                    CreateStaffRequest(
                        name = state.fullName.trim(),
                        email = state.email.trim(),
                        password = state.password,
                        passwordConfirmation = state.confirmPassword,
                        role = if (state.role == "Owner") "owner" else "kasir",
                        phone = state.phoneNumber.takeIf { it.isNotBlank() }
                    )
                )

                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.update {
                        it.copy(
                            isSubmitting = false,
                            showForm = false,
                            successMessage = "Staff berhasil ditambahkan"
                        )
                    }
                    loadStaff()
                } else {
                    _uiState.update {
                        it.copy(
                            isSubmitting = false,
                            formError = parseError(response.errorBody()?.string())
                                ?: "Gagal menambahkan staff"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isSubmitting = false,
                        formError = "Terjadi kesalahan koneksi: ${e.message}"
                    )
                }
            }
        }
    }

    fun askDelete(user: User) {
        _uiState.update { it.copy(staffToDelete = user) }
    }

    fun cancelDelete() {
        _uiState.update { it.copy(staffToDelete = null) }
    }

    fun confirmDelete() {
        val user = _uiState.value.staffToDelete ?: return

        viewModelScope.launch {
            _uiState.update { it.copy(staffToDelete = null, isLoading = true) }

            try {
                val response = RetrofitClient.instance.deleteStaff(user.id?.toString().orEmpty())

                if (response.isSuccessful) {
                    _uiState.update { it.copy(successMessage = "Staff berhasil dihapus") }
                    loadStaff()
                } else {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorMessage = parseError(response.errorBody()?.string())
                                ?: "Gagal menghapus staff"
                        )
                    }
                }
            } catch (e: Exception) {
                _uiState.update {
                    it.copy(
                        isLoading = false,
                        errorMessage = "Terjadi kesalahan koneksi: ${e.message}"
                    )
                }
            }
        }
    }

    fun consumeSuccessMessage() {
        _uiState.update { it.copy(successMessage = null) }
    }

    private fun parseError(body: String?): String? {
        if (body.isNullOrBlank()) return null

        return try {
            val json = JSONObject(body)
            val message = json.optString("message").takeIf { it.isNotBlank() }
            val errors = json.optJSONObject("errors")

            val firstError = errors?.keys()?.asSequence()?.firstOrNull()?.let { key ->
                errors.optJSONArray(key)?.optString(0)
            }

            firstError?.takeIf { it.isNotBlank() } ?: message
        } catch (e: Exception) {
            null
        }
    }
}

/** Role display helper untuk UI staff. */
fun UserRole.staffLabel(): String = when (this) {
    UserRole.OWNER -> "Owner"
    UserRole.KASIR -> "Kasir"
}
