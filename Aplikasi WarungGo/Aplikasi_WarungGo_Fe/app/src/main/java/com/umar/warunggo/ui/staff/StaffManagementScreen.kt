package com.umar.warunggo.ui.staff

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
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Group
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import coil.compose.AsyncImage
import com.umar.warunggo.data.model.User
import com.umar.warunggo.data.model.UserRole
import com.umar.warunggo.ui.components.AppTextField
import com.umar.warunggo.ui.components.DropdownField
import com.umar.warunggo.ui.components.EmptyState
import com.umar.warunggo.ui.components.PasswordField
import com.umar.warunggo.ui.components.PrimaryButton
import com.umar.warunggo.ui.theme.InfoBlue
import com.umar.warunggo.ui.theme.SuccessGreen
import com.umar.warunggo.utils.ProfileImageUtils

/**
 * Halaman Kelola Staff (khusus owner).
 *
 * Owner dapat menambahkan kasir (pelayan transaksi) maupun owner kedua
 * (co-owner) pada warung yang sama, dan menghapus staff yang sudah tidak aktif.
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun StaffManagementScreen(
    onBackClick: () -> Unit,
    viewModel: StaffViewModel = viewModel(),
    modifier: Modifier = Modifier
) {
    val uiState by viewModel.uiState.collectAsState()
    val snackbarHostState = remember { SnackbarHostState() }
    var roleExpanded by remember { mutableStateOf(false) }

    LaunchedEffect(uiState.successMessage) {
        uiState.successMessage?.let {
            snackbarHostState.showSnackbar(it)
            viewModel.consumeSuccessMessage()
        }
    }

    LaunchedEffect(uiState.errorMessage) {
        uiState.errorMessage?.let {
            snackbarHostState.showSnackbar(it)
        }
    }

    if (uiState.staffToDelete != null) {
        AlertDialog(
            onDismissRequest = viewModel::cancelDelete,
            title = { Text("Hapus Staff") },
            text = {
                Text("Hapus ${uiState.staffToDelete?.name.orEmpty()} dari warung ini? Akses login staff tersebut akan dicabut.")
            },
            confirmButton = {
                TextButton(onClick = viewModel::confirmDelete) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = viewModel::cancelDelete) { Text("Batal") }
            }
        )
    }

    Scaffold(
        modifier = modifier,
        topBar = {
            TopAppBar(
                title = { Text("Kelola Staff", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBackClick) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                }
            )
        },
        snackbarHost = { SnackbarHost(snackbarHostState) }
    ) { padding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .imePadding()
        ) {
            if (uiState.showForm) {
                StaffForm(
                    uiState = uiState,
                    roleExpanded = roleExpanded,
                    onRoleExpandedChange = { roleExpanded = it },
                    onRoleChanged = viewModel::onRoleChanged,
                    onFullNameChanged = viewModel::onFullNameChanged,
                    onEmailChanged = viewModel::onEmailChanged,
                    onPhoneNumberChanged = viewModel::onPhoneNumberChanged,
                    onPasswordChanged = viewModel::onPasswordChanged,
                    onConfirmPasswordChanged = viewModel::onConfirmPasswordChanged,
                    onTogglePasswordVisibility = viewModel::togglePasswordVisibility,
                    onToggleConfirmPasswordVisibility = viewModel::toggleConfirmPasswordVisibility,
                    onSubmit = viewModel::submitStaff,
                    onCancel = viewModel::closeForm
                )
            } else {
                StaffList(
                    uiState = uiState,
                    onAddStaff = viewModel::openForm,
                    onDeleteStaff = viewModel::askDelete,
                    onRetry = viewModel::loadStaff
                )
            }
        }
    }
}

@Composable
private fun StaffList(
    uiState: StaffUiState,
    onAddStaff: () -> Unit,
    onDeleteStaff: (User) -> Unit,
    onRetry: () -> Unit
) {
    Column(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.padding(16.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = "Staff warung ini",
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.SemiBold,
                    modifier = Modifier.weight(1f)
                )

                // Tombol kecil, rata kanan, dengan ikon plus.
                FilledTonalButton(
                    onClick = onAddStaff,
                    contentPadding = androidx.compose.foundation.layout.PaddingValues(
                        horizontal = 12.dp,
                        vertical = 6.dp
                    )
                ) {
                    Icon(
                        imageVector = Icons.Filled.Add,
                        contentDescription = null,
                        modifier = Modifier.size(18.dp)
                    )
                    Spacer(modifier = Modifier.width(6.dp))
                    Text(text = "Tambah", style = MaterialTheme.typography.labelLarge)
                }
            }
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = "Kasir melayani transaksi, sedangkan owner kedua dapat mengelola seluruh data warung.",
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        if (uiState.isLoading && uiState.staff.isEmpty()) {
            Box(
                modifier = Modifier.fillMaxSize(),
                contentAlignment = Alignment.Center
            ) {
                CircularProgressIndicator()
            }
            return@Column
        }

        if (uiState.staff.isEmpty()) {
            EmptyState(
                title = "Belum ada staff",
                message = "Tambahkan kasir atau owner kedua untuk membantu mengelola warung Anda.",
                actionText = "Tambah Staff",
                onActionClick = onAddStaff
            )
            if (uiState.errorMessage != null) {
                TextButton(onClick = onRetry) {
                    Text("Muat ulang")
                }
            }
            return@Column
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = androidx.compose.foundation.layout.PaddingValues(
                start = 16.dp,
                end = 16.dp,
                bottom = 24.dp
            ),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            items(uiState.staff) { user ->
                StaffCard(user = user, onDelete = { onDeleteStaff(user) })
            }
        }
    }
}

@Composable
private fun StaffCard(user: User, onDelete: () -> Unit) {
    val role = user.role ?: UserRole.KASIR
    val avatarUrl = remember(user.avatarUrl, user.profilePhoto) {
        ProfileImageUtils.getFullAvatarUrl(user.avatarUrl ?: user.profilePhoto)
    }
    var avatarFailed by remember(avatarUrl) { mutableStateOf(false) }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        // Tinggi kartu mengikuti isi (wrap content), bukan tinggi tetap.
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            // Avatar foto profil staff (fallback ke ikon bila belum ada foto).
            if (!avatarUrl.isNullOrBlank() && !avatarFailed) {
                AsyncImage(
                    model = avatarUrl,
                    contentDescription = user.name,
                    contentScale = ContentScale.Crop,
                    onError = { avatarFailed = true },
                    modifier = Modifier
                        .size(44.dp)
                        .clip(CircleShape)
                )
            } else {
                Box(
                    modifier = Modifier
                        .size(44.dp)
                        .clip(CircleShape)
                        .background(MaterialTheme.colorScheme.primary.copy(alpha = 0.12f)),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Filled.Person,
                        contentDescription = null,
                        modifier = Modifier.size(24.dp),
                        tint = MaterialTheme.colorScheme.primary
                    )
                }
            }

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                // Nama + status role sejajar (di samping nama).
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = user.name.orEmpty(),
                        style = MaterialTheme.typography.bodyLarge,
                        fontWeight = FontWeight.SemiBold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f, fill = false)
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    RoleBadge(role = role)
                }

                Text(
                    text = user.email.orEmpty(),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                if (!user.phone.isNullOrBlank()) {
                    Text(
                        text = user.phone.orEmpty(),
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            IconButton(onClick = onDelete) {
                Icon(
                    imageVector = Icons.Filled.Delete,
                    contentDescription = "Hapus staff",
                    tint = MaterialTheme.colorScheme.error
                )
            }
        }
    }
}

/** Badge status role di samping nama staff. */
@Composable
private fun RoleBadge(role: UserRole) {
    val (label, color) = when (role) {
        UserRole.OWNER -> "Owner" to SuccessGreen
        UserRole.KASIR -> "Kasir" to InfoBlue
    }

    Surface(
        color = color.copy(alpha = 0.15f),
        shape = RoundedCornerShape(6.dp)
    ) {
        Text(
            text = label,
            style = MaterialTheme.typography.labelSmall,
            fontWeight = FontWeight.SemiBold,
            color = color,
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
        )
    }
}

@Composable
private fun StaffForm(
    uiState: StaffUiState,
    roleExpanded: Boolean,
    onRoleExpandedChange: (Boolean) -> Unit,
    onRoleChanged: (String) -> Unit,
    onFullNameChanged: (String) -> Unit,
    onEmailChanged: (String) -> Unit,
    onPhoneNumberChanged: (String) -> Unit,
    onPasswordChanged: (String) -> Unit,
    onConfirmPasswordChanged: (String) -> Unit,
    onTogglePasswordVisibility: () -> Unit,
    onToggleConfirmPasswordVisibility: () -> Unit,
    onSubmit: () -> Unit,
    onCancel: () -> Unit
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        Text(
            text = "Tambah Staff Baru",
            style = MaterialTheme.typography.titleLarge,
            fontWeight = FontWeight.Bold
        )
        Text(
            text = "Staff otomatis tergabung pada warung Anda dan langsung dapat login memakai email & password ini.",
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        // Pilihan role di bagian paling atas form
        DropdownField(
            value = uiState.role,
            options = STAFF_ROLE_OPTIONS,
            onValueChange = onRoleChanged,
            label = "Pilih Role",
            optionLabel = { it },
            expanded = roleExpanded,
            onExpandedChange = onRoleExpandedChange
        )

        AppTextField(
            value = uiState.fullName,
            onValueChange = onFullNameChanged,
            label = "Nama Lengkap",
            placeholder = "Masukkan nama lengkap",
            leadingIcon = Icons.Filled.Person,
            keyboardType = KeyboardType.Text,
            imeAction = ImeAction.Next,
            errorMessage = uiState.fullNameError,
            enabled = !uiState.isSubmitting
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
            enabled = !uiState.isSubmitting
        )

        AppTextField(
            value = uiState.phoneNumber,
            onValueChange = onPhoneNumberChanged,
            label = "Nomor Telepon",
            placeholder = "08xxxxxxxxxx",
            leadingIcon = Icons.Filled.Phone,
            keyboardType = KeyboardType.Phone,
            imeAction = ImeAction.Next,
            enabled = !uiState.isSubmitting
        )

        PasswordField(
            value = uiState.password,
            onValueChange = onPasswordChanged,
            label = "Password",
            placeholder = "Minimal 8 karakter",
            isPasswordVisible = uiState.isPasswordVisible,
            onTogglePasswordVisibility = onTogglePasswordVisibility,
            errorMessage = uiState.passwordError,
            imeAction = ImeAction.Next,
            enabled = !uiState.isSubmitting
        )

        PasswordField(
            value = uiState.confirmPassword,
            onValueChange = onConfirmPasswordChanged,
            label = "Konfirmasi Password",
            placeholder = "Ulangi password",
            isPasswordVisible = uiState.isConfirmPasswordVisible,
            onTogglePasswordVisibility = onToggleConfirmPasswordVisibility,
            errorMessage = uiState.confirmPasswordError,
            imeAction = ImeAction.Done,
            onImeAction = onSubmit,
            enabled = !uiState.isSubmitting
        )

        uiState.formError?.let {
            Text(
                text = it,
                color = MaterialTheme.colorScheme.error,
                style = MaterialTheme.typography.bodySmall,
                textAlign = TextAlign.Start
            )
        }

        PrimaryButton(
            text = "Simpan Staff",
            onClick = onSubmit,
            enabled = uiState.isFormValid,
            isLoading = uiState.isSubmitting,
            modifier = Modifier.fillMaxWidth()
        )

        OutlinedButton(
            onClick = onCancel,
            enabled = !uiState.isSubmitting,
            modifier = Modifier.fillMaxWidth()
        ) {
            Text("Batal")
        }

        Spacer(modifier = Modifier.height(8.dp))
    }
}
