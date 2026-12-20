package com.umar.warunggo.ui.auth.register

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.ClickableText
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Store
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material3.Checkbox
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.ColorFilter
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.SpanStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.R
import com.umar.warunggo.ui.components.AppTextField
import com.umar.warunggo.ui.components.DropdownField
import com.umar.warunggo.ui.components.PasswordField
import com.umar.warunggo.ui.components.PasswordStrengthIndicator
import com.umar.warunggo.ui.components.PrimaryButton
import com.umar.warunggo.ui.components.RecaptchaCheckbox

/**
 * Register Screen.
 *
 * Langkah 1: data diri owner (register hanya untuk owner, tanpa pilih role).
 * Langkah 2: informasi warung, lalu kirim OTP.
 */
@Composable
fun RegisterScreen(
    onRegisterSuccess: (String) -> Unit,
    onNavigateToLogin: () -> Unit,
    viewModel: RegisterViewModel = viewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    val snackbarHostState = remember { SnackbarHostState() }

    LaunchedEffect(uiState.generalError) {
        uiState.generalError?.let { error ->
            snackbarHostState.showSnackbar(error)
            viewModel.clearError()
        }
    }

    Scaffold(
        snackbarHost = { SnackbarHost(snackbarHostState) }
    ) { paddingValues ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(MaterialTheme.colorScheme.background)
                .padding(paddingValues)
                .imePadding()
        ) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(24.dp),
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Spacer(modifier = Modifier.height(24.dp))

                RegisterHeader(
                    title = if (uiState.currentStep == 1) "Buat Akun Owner" else "Informasi Warung",
                    subtitle = if (uiState.currentStep == 1) {
                        "Daftar untuk mulai mengelola warung"
                    } else {
                        "Lengkapi data warung Anda agar langsung siap dipakai"
                    }
                )

                Spacer(modifier = Modifier.height(16.dp))

                StepIndicator(currentStep = uiState.currentStep, totalSteps = 2)

                Spacer(modifier = Modifier.height(24.dp))

                if (uiState.currentStep == 1) {
                    DataDiriForm(
                        uiState = uiState,
                        onFullNameChanged = viewModel::onFullNameChanged,
                        onEmailChanged = viewModel::onEmailChanged,
                        onPhoneNumberChanged = viewModel::onPhoneNumberChanged,
                        onPasswordChanged = viewModel::onPasswordChanged,
                        onConfirmPasswordChanged = viewModel::onConfirmPasswordChanged,
                        onTogglePasswordVisibility = viewModel::onTogglePasswordVisibility,
                        onToggleConfirmPasswordVisibility = viewModel::onToggleConfirmPasswordVisibility,
                        onTermsAcceptedChanged = viewModel::onTermsAcceptedChanged,
                        onNextClick = viewModel::onNextStep
                    )

                    Spacer(modifier = Modifier.height(16.dp))
                    LoginPrompt(onClick = onNavigateToLogin)
                    Spacer(modifier = Modifier.height(24.dp))
                } else {
                    StoreInfoForm(
                        uiState = uiState,
                        onStoreNameChanged = viewModel::onStoreNameChanged,
                        onStoreAddressChanged = viewModel::onStoreAddressChanged,
                        onStorePhoneChanged = viewModel::onStorePhoneChanged,
                        onStoreCategoryChanged = viewModel::onStoreCategoryChanged,
                        onOperationalHoursChanged = viewModel::onOperationalHoursChanged,
                        onCaptchaTokenChanged = viewModel::onCaptchaTokenChanged,
                        onBackClick = viewModel::onPreviousStep,
                        onRegisterClick = {
                            viewModel.onRegisterClick { email ->
                                onRegisterSuccess(email)
                            }
                        }
                    )
                    Spacer(modifier = Modifier.height(24.dp))
                }
            }
        }
    }
}

@Composable
private fun RegisterHeader(title: String, subtitle: String) {
    AnimatedVisibility(visible = true, enter = fadeIn()) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            modifier = Modifier.fillMaxWidth()
        ) {
            Image(
                painter = painterResource(id = R.drawable.cart),
                contentDescription = "Logo WarungGo",
                modifier = Modifier.size(100.dp),
                colorFilter = ColorFilter.tint(MaterialTheme.colorScheme.primary)
            )

            Spacer(modifier = Modifier.height(16.dp))

            Text(
                text = title,
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onBackground,
                textAlign = TextAlign.Center
            )

            Spacer(modifier = Modifier.height(8.dp))

            Text(
                text = subtitle,
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                textAlign = TextAlign.Center
            )
        }
    }
}

@Composable
private fun StepIndicator(currentStep: Int, totalSteps: Int) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Row(
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            repeat(totalSteps) { index ->
                val active = index + 1 <= currentStep
                Box(
                    modifier = Modifier
                        .size(width = if (active) 40.dp else 24.dp, height = 6.dp)
                        .background(
                            color = if (active) MaterialTheme.colorScheme.primary
                            else MaterialTheme.colorScheme.outlineVariant,
                            shape = MaterialTheme.shapes.small
                        )
                )
            }
        }

        Spacer(modifier = Modifier.height(8.dp))

        Text(
            text = "Langkah $currentStep dari $totalSteps",
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}

@Composable
private fun DataDiriForm(
    uiState: RegisterUiState,
    onFullNameChanged: (String) -> Unit,
    onEmailChanged: (String) -> Unit,
    onPhoneNumberChanged: (String) -> Unit,
    onPasswordChanged: (String) -> Unit,
    onConfirmPasswordChanged: (String) -> Unit,
    onTogglePasswordVisibility: () -> Unit,
    onToggleConfirmPasswordVisibility: () -> Unit,
    onTermsAcceptedChanged: (Boolean) -> Unit,
    onNextClick: () -> Unit
) {
    Column(
        modifier = Modifier.fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        AppTextField(
            value = uiState.fullName,
            onValueChange = onFullNameChanged,
            label = "Nama Lengkap",
            placeholder = "Masukkan nama lengkap",
            leadingIcon = Icons.Filled.Person,
            keyboardType = KeyboardType.Text,
            imeAction = ImeAction.Next,
            errorMessage = uiState.fullNameError,
            enabled = !uiState.isLoading
        )

        AppTextField(
            value = uiState.email,
            onValueChange = onEmailChanged,
            label = "Email",
            placeholder = "contoh@email.com",
            leadingIcon = Icons.Filled.Email,
            keyboardType = KeyboardType.Email,
            imeAction = ImeAction.Next,
            errorMessage = uiState.emailError,
            enabled = !uiState.isLoading
        )

        AppTextField(
            value = uiState.phoneNumber,
            onValueChange = onPhoneNumberChanged,
            label = "Nomor Telepon",
            placeholder = "08xxxxxxxxxx",
            leadingIcon = Icons.Filled.Phone,
            keyboardType = KeyboardType.Phone,
            imeAction = ImeAction.Next,
            errorMessage = uiState.phoneNumberError,
            enabled = !uiState.isLoading
        )

        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            PasswordField(
                value = uiState.password,
                onValueChange = onPasswordChanged,
                label = "Password",
                placeholder = "Minimal 8 karakter",
                isPasswordVisible = uiState.isPasswordVisible,
                onTogglePasswordVisibility = onTogglePasswordVisibility,
                errorMessage = uiState.passwordError,
                imeAction = ImeAction.Next,
                enabled = !uiState.isLoading
            )

            if (uiState.password.isNotEmpty()) {
                PasswordStrengthIndicator(password = uiState.password)
            }
        }

        PasswordField(
            value = uiState.confirmPassword,
            onValueChange = onConfirmPasswordChanged,
            label = "Konfirmasi Password",
            placeholder = "Ulangi password",
            isPasswordVisible = uiState.isConfirmPasswordVisible,
            onTogglePasswordVisibility = onToggleConfirmPasswordVisibility,
            errorMessage = uiState.confirmPasswordError,
            imeAction = ImeAction.Done,
            enabled = !uiState.isLoading
        )

        TermsCheckbox(
            checked = uiState.isTermsAccepted,
            onCheckedChange = onTermsAcceptedChanged,
            enabled = !uiState.isLoading
        )

        PrimaryButton(
            text = "Lanjut ke Informasi Warung",
            onClick = onNextClick,
            enabled = uiState.isDataDiriValid && !uiState.isLoading,
            isLoading = false,
            modifier = Modifier.fillMaxWidth()
        )
    }
}

@Composable
private fun StoreInfoForm(
    uiState: RegisterUiState,
    onStoreNameChanged: (String) -> Unit,
    onStoreAddressChanged: (String) -> Unit,
    onStorePhoneChanged: (String) -> Unit,
    onStoreCategoryChanged: (String) -> Unit,
    onOperationalHoursChanged: (String) -> Unit,
    onCaptchaTokenChanged: (String?) -> Unit,
    onBackClick: () -> Unit,
    onRegisterClick: () -> Unit
) {
    var categoryExpanded by remember { mutableStateOf(false) }
    var hoursExpanded by remember { mutableStateOf(false) }

    Column(
        modifier = Modifier.fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        AppTextField(
            value = uiState.storeName,
            onValueChange = onStoreNameChanged,
            label = "Nama Warung",
            placeholder = "Contoh: Warung Bu Siti",
            leadingIcon = Icons.Filled.Store,
            keyboardType = KeyboardType.Text,
            imeAction = ImeAction.Next,
            errorMessage = uiState.storeNameError,
            enabled = !uiState.isLoading
        )

        AppTextField(
            value = uiState.storePhone,
            onValueChange = onStorePhoneChanged,
            label = "Telepon Warung",
            placeholder = "08xxxxxxxxxx",
            leadingIcon = Icons.Filled.Phone,
            keyboardType = KeyboardType.Phone,
            imeAction = ImeAction.Next,
            enabled = !uiState.isLoading
        )

        AppTextField(
            value = uiState.storeAddress,
            onValueChange = onStoreAddressChanged,
            label = "Alamat Warung",
            placeholder = "Alamat lengkap warung",
            keyboardType = KeyboardType.Text,
            imeAction = ImeAction.Next,
            enabled = !uiState.isLoading
        )

        DropdownField(
            value = uiState.storeCategory,
            options = BUSINESS_CATEGORIES,
            onValueChange = onStoreCategoryChanged,
            label = "Kategori Bisnis",
            optionLabel = { it },
            expanded = categoryExpanded,
            onExpandedChange = { categoryExpanded = it }
        )

        DropdownField(
            value = uiState.operationalHours,
            options = OPERATIONAL_HOURS_OPTIONS,
            onValueChange = onOperationalHoursChanged,
            label = "Jam Operasional",
            optionLabel = { it },
            expanded = hoursExpanded,
            onExpandedChange = { hoursExpanded = it }
        )

        RecaptchaCheckbox(
            resetKey = uiState.captchaResetKey,
            enabled = !uiState.isLoading,
            isError = uiState.captchaError != null,
            action = com.google.android.recaptcha.RecaptchaAction.SIGNUP,
            onTokenChanged = onCaptchaTokenChanged
        )

        PrimaryButton(
            text = "Daftar",
            onClick = onRegisterClick,
            enabled = uiState.isStoreValid && !uiState.isLoading,
            isLoading = uiState.isLoading,
            modifier = Modifier.fillMaxWidth()
        )

        OutlinedButton(
            onClick = onBackClick,
            enabled = !uiState.isLoading,
            modifier = Modifier.fillMaxWidth()
        ) {
            androidx.compose.material3.Icon(
                imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                contentDescription = null,
                modifier = Modifier.size(18.dp)
            )
            Spacer(modifier = Modifier.width(8.dp))
            Text("Kembali ke Data Diri")
        }
    }
}

@Composable
private fun TermsCheckbox(
    checked: Boolean,
    onCheckedChange: (Boolean) -> Unit,
    enabled: Boolean
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Checkbox(
            checked = checked,
            onCheckedChange = onCheckedChange,
            enabled = enabled
        )
        Text(
            text = "Saya menyetujui Syarat & Ketentuan",
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(start = 8.dp)
        )
    }
}

@Composable
private fun LoginPrompt(onClick: () -> Unit) {
    val annotatedText = buildAnnotatedString {
        withStyle(style = SpanStyle(color = MaterialTheme.colorScheme.onSurfaceVariant)) {
            append("Sudah punya akun? ")
        }
        pushStringAnnotation(tag = "LOGIN", annotation = "login")
        withStyle(
            style = SpanStyle(
                color = MaterialTheme.colorScheme.primary,
                fontWeight = FontWeight.Bold
            )
        ) {
            append("Login")
        }
        pop()
    }

    ClickableText(
        text = annotatedText,
        style = MaterialTheme.typography.bodyMedium,
        onClick = { offset ->
            annotatedText.getStringAnnotations(
                tag = "LOGIN",
                start = offset,
                end = offset
            ).firstOrNull()?.let {
                onClick()
            }
        }
    )
}
