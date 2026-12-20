package com.umar.warunggo.ui.auth.register

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.api.VerifyOtpRequest
import com.umar.warunggo.ui.components.PrimaryButton
import kotlinx.coroutines.launch

@Composable
fun OtpVerificationScreen(
    email: String,
    onVerificationSuccess: (token: String) -> Unit
) {
    var otpCode by remember { mutableStateOf("") }
    var isLoading by remember { mutableStateOf(false) }
    var errorMessage by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center
    ) {
        Text("Verifikasi Email", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
        Spacer(modifier = Modifier.height(8.dp))
        Text("Masukkan 6 digit kode OTP yang dikirim ke:", textAlign = TextAlign.Center)
        Text(email, fontWeight = FontWeight.Bold)

        Spacer(modifier = Modifier.height(24.dp))

        OutlinedTextField(
            value = otpCode,
            onValueChange = { input ->
                val cleanInput = input.filter { it.isDigit() }
                if (cleanInput.length <= 6) {
                    otpCode = cleanInput
                }
            },
            label = { Text("Kode OTP") },
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.fillMaxWidth()
        )

        errorMessage?.let {
            Spacer(modifier = Modifier.height(8.dp))
            Text(it, color = MaterialTheme.colorScheme.error)
        }

        Spacer(modifier = Modifier.height(24.dp))

        PrimaryButton(
            text = "Verifikasi",
            enabled = otpCode.length == 6 && !isLoading,
            isLoading = isLoading,
            onClick = {
                scope.launch {
                    isLoading = true
                    errorMessage = null
                    try {
                        val response = RetrofitClient.instance.verifyOtp(VerifyOtpRequest(email, otpCode))
                        if (response.isSuccessful && response.body()?.success == true) {
                            val token = response.body()?.data?.token ?: ""
                            onVerificationSuccess(token)
                        } else {
                            errorMessage = response.body()?.message ?: "OTP tidak valid"
                        }
                    } catch (e: Exception) {
                        errorMessage = "Terjadi kesalahan koneksi"
                    } finally {
                        isLoading = false
                    }
                }
            },
            modifier = Modifier.fillMaxWidth()
        )
    }
}