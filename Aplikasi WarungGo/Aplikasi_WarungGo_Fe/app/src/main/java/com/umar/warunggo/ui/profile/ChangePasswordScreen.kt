package com.umar.warunggo.ui.profile

import android.widget.Toast
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.ui.components.PasswordField
import com.umar.warunggo.ui.components.PasswordStrengthIndicator
import com.umar.warunggo.ui.components.PrimaryButton

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChangePasswordScreen(
    viewModel: ChangePasswordViewModel = viewModel(),
    onNavigateBack: () -> Unit = {}
) {
    val context = LocalContext.current
    val uiState by viewModel.uiState.collectAsStateWithLifecycle()

    // Menangani toast feedback saat sukses
    LaunchedEffect(uiState.isSuccess) {
        if (uiState.isSuccess) {
            Toast.makeText(context, "Password berhasil diperbarui!", Toast.LENGTH_SHORT).show()
            onNavigateBack()
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Ubah Password", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onNavigateBack) {
                        Icon(imageVector = Icons.Default.ArrowBack, contentDescription = "Kembali")
                    }
                }
            )
        }
    ) { paddingValues ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(paddingValues)
                .verticalScroll(rememberScrollState())
                .padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            // Pesan Error umum (termasuk hasil parse 422/400 dari API Laravel)
            uiState.errorMessage?.let { message ->
                Card(
                    colors = CardDefaults.cardColors(
                        containerColor = MaterialTheme.colorScheme.errorContainer
                    ),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text(
                        text = message,
                        color = MaterialTheme.colorScheme.onErrorContainer,
                        style = MaterialTheme.typography.bodyMedium,
                        modifier = Modifier.padding(16.dp)
                    )
                }
            }

            // Password saat ini
            PasswordField(
                value = uiState.currentPassword,
                onValueChange = { viewModel.updateCurrentPassword(it) },
                label = "Password Saat Ini",
                placeholder = "Masukkan password saat ini",
                isPasswordVisible = uiState.isCurrentPasswordVisible,
                onTogglePasswordVisibility = { viewModel.toggleCurrentPasswordVisibility() },
                errorMessage = uiState.currentPasswordError,
                imeAction = ImeAction.Next,
                enabled = !uiState.isLoading
            )

            // Password baru + indikator kekuatan
            Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                PasswordField(
                    value = uiState.newPassword,
                    onValueChange = { viewModel.updateNewPassword(it) },
                    label = "Password Baru",
                    placeholder = "Minimal 8 karakter (besar, kecil, angka)",
                    isPasswordVisible = uiState.isNewPasswordVisible,
                    onTogglePasswordVisibility = { viewModel.toggleNewPasswordVisibility() },
                    errorMessage = uiState.newPasswordError,
                    imeAction = ImeAction.Next,
                    enabled = !uiState.isLoading
                )

                PasswordStrengthIndicator(password = uiState.newPassword)
            }

            // Konfirmasi password baru
            PasswordField(
                value = uiState.confirmPassword,
                onValueChange = { viewModel.updateConfirmPassword(it) },
                label = "Konfirmasi Password Baru",
                placeholder = "Ulangi password baru",
                isPasswordVisible = uiState.isConfirmPasswordVisible,
                onTogglePasswordVisibility = { viewModel.toggleConfirmPasswordVisibility() },
                errorMessage = uiState.confirmPasswordError,
                imeAction = ImeAction.Done,
                onImeAction = { viewModel.changePassword() },
                enabled = !uiState.isLoading
            )

            Text(
                text = "Password baru harus minimal 8 karakter, mengandung huruf besar, " +
                        "huruf kecil, dan angka, serta berbeda dari password lama.",
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            // Tombol Simpan: diblokir saat form belum valid (termasuk password sama dengan lama)
            PrimaryButton(
                text = "Simpan Password Baru",
                onClick = { viewModel.changePassword() },
                enabled = uiState.isFormValid,
                isLoading = uiState.isLoading,
                modifier = Modifier.fillMaxWidth()
            )
        }
    }
}
