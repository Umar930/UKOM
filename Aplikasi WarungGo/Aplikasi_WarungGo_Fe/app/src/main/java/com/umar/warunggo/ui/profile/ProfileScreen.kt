package com.umar.warunggo.ui.profile

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.tooling.preview.Preview
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts.GetContent
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import coil.compose.AsyncImage
import com.umar.warunggo.ui.components.header.NotificationIndicators
import com.umar.warunggo.ui.notification.NotificationViewModel
import com.umar.warunggo.data.model.BusinessSummary
import com.umar.warunggo.data.model.ProfileData
import com.umar.warunggo.data.model.SettingsMenuItem
import com.umar.warunggo.data.model.StoreInfo
import com.umar.warunggo.data.model.UserRole
import com.umar.warunggo.ui.theme.AccentPaletteSetting
import com.umar.warunggo.ui.theme.ThemeModeSetting
import com.umar.warunggo.ui.theme.ThemePreferencesManager
import com.umar.warunggo.ui.theme.WarungGoTheme
import com.umar.warunggo.ui.components.header.PageHeader
import java.text.SimpleDateFormat
import java.util.*
import com.umar.warunggo.R
import coil.request.ImageRequest
import coil.request.CachePolicy
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.ui.profile.EditProfileScreen
import android.util.Log
import com.umar.warunggo.utils.ProfileImageUtils

/**
 * Main Profile Screen
 * Displays user profile, business summary, store info, and settings
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileScreen(
    viewModel: ProfileViewModel = viewModel(),
    notificationViewModel: NotificationViewModel = viewModel(),
    onNavigateBack: () -> Unit = {},
    onEditProfile: () -> Unit = {},
    onChangePassword: () -> Unit = {},
    onEditStore: () -> Unit = {},
    onManageStaff: () -> Unit = {},
    onOpenSettings: (String) -> Unit = {},
    onLogout: () -> Unit = {}
) {
val context = LocalContext.current
    val Context = LocalContext.current
    val uiState by viewModel.uiState.collectAsStateWithLifecycle()
    val notificationState by notificationViewModel.uiState.collectAsStateWithLifecycle()
    val themePreferences by ThemePreferencesManager.settings.collectAsStateWithLifecycle()
    // Collect user session secara reaktif agar avatar & info warung langsung ter-update
    // saat berubah (misal setelah edit info warung / ganti foto profil)
    val currentSessionUser by com.umar.warunggo.data.session.SessionManager.currentUser.collectAsStateWithLifecycle()
    var showThemeDialog by remember { mutableStateOf(false) }
    val imagePickerLauncher = rememberLauncherForActivityResult(GetContent()) { uri ->
        if (uri != null) {
            viewModel.updateAvatar(context, uri)
        } else {
            viewModel.hideImagePicker()
        }
    }


    val lifecycleOwner = LocalLifecycleOwner.current
    DisposableEffect(lifecycleOwner) {
        val observer = LifecycleEventObserver { _, event ->
            if (event == Lifecycle.Event.ON_RESUME) {
                // Hanya muat ulang bila data profil belum pernah dimuat.
                // Refresh berikutnya dilakukan secara senyap (tanpa indikator loading).
                if (uiState.profileData == null) {
                    viewModel.loadProfileData()
                }
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        onDispose {
            lifecycleOwner.lifecycle.removeObserver(observer)
        }
    }


    LaunchedEffect(uiState.showImagePicker) {
        if (uiState.showImagePicker) {
            imagePickerLauncher.launch("image/*")
        }
    }

    LaunchedEffect(currentSessionUser) {
        if (currentSessionUser != null) {
            viewModel.refreshProfileData()
        }
    }

    Column(modifier = Modifier.fillMaxSize()) {

        PageHeader(
            pageName = "Profil",
            showActions = false,
            onNotificationClick = { onOpenSettings("notifications") },
            notificationIndicators = NotificationIndicators(
                hasLowStockAlert = notificationState.hasLowStockAlert,
                hasTransactionAlert = notificationState.hasTransactionAlert
            ),
            profileImageUrl = uiState.profileData?.avatarUrl,
            notificationBadgeCount = notificationState.unreadCount
        )

        // Content langsung tanpa TopAppBar kosong
        Box(
            modifier = Modifier.fillMaxSize()
        ) {
            when {
                uiState.isLoading && uiState.profileData == null -> {
                    LoadingState()
                }
                uiState.error != null -> {
                    ErrorState(
                        message = uiState.error ?: "Terjadi kesalahan",
                        onRetry = { viewModel.loadProfileData() }
                    )
                }
                uiState.profileData != null -> {
                    ProfileContent(
                        profileData = uiState.profileData!!,
                        businessSummary = uiState.businessSummary,
                        onAvatarClick = { viewModel.showImagePicker() },
                        onEditProfile = onEditProfile,
                        onEditStore = onEditStore,
                        onManageStaff = onManageStaff,
                        onChangePassword = onChangePassword,
                        onOpenSettings = { settingId ->
                            when (settingId) {
                                "theme" -> showThemeDialog = true
                                "edit_profile", "profile", "edit" -> onEditProfile()
                                else -> onOpenSettings(settingId)
                            }
                        },
                        onLogoutClick = { viewModel.showLogoutDialog() }
                    )
                }
            }
        }

        // Logout confirmation dialog
        if (uiState.showLogoutDialog) {
            LogoutConfirmationDialog(
                onConfirm = {
                    viewModel.logout(context)
                    onLogout()
                },
                onDismiss = { viewModel.hideLogoutDialog() }
            )
        }

        if (showThemeDialog) {
            ThemeSettingsDialog(
                themePreferences = themePreferences,
                onThemeModeSelected = {
                    ThemePreferencesManager.setThemeMode(it)
                },
                onAccentSelected = {
                    ThemePreferencesManager.setAccentPalette(it)
                },
                onDismiss = { showThemeDialog = false }
            )
        }
    } // End Column
}

/**
 * Main content with all profile sections
 */
@Composable
private fun ProfileContent(
    profileData: ProfileData,
    businessSummary: BusinessSummary?,
    onAvatarClick: () -> Unit,
    onEditProfile: () -> Unit,
    onEditStore: () -> Unit,
    onManageStaff: () -> Unit,
    onChangePassword: () -> Unit,
    onOpenSettings: (String) -> Unit,
    onLogoutClick: () -> Unit
) {
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Section 1: Profile Header
        item {
            ProfileHeader(
                profileData = profileData,
                onAvatarClick = onAvatarClick,
                onEditProfile = onEditProfile,
                onLogoutClick = onLogoutClick
            )
        }

        // Section 2: Business Summary Dashboard
        if (businessSummary != null) {
            item {
                Text(
                    text = "Ringkasan Bisnis",
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.SemiBold,
                    modifier = Modifier.padding(top = 8.dp)
                )
            }

            item {
                BusinessSummaryGrid(
                    businessSummary = businessSummary,
                    onItemClick = { /* Navigate to details */ }
                )
            }
        }

        // Section 3: Store Information
        item {
            Text(
                text = "Informasi Warung",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(top = 8.dp)
            )
        }

        item {
            StoreInfoCard(
                storeInfo = profileData.storeInfo,
                isOwner = profileData.role == UserRole.OWNER,
                onEditStore = onEditStore
            )
        }

        // Section 4: Account Information
        item {
            Text(
                text = "Informasi Akun",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(top = 8.dp)
            )
        }

        item {
            AccountInfoCard(profileData = profileData)
        }

        // Section 5: Settings Menu
        item {
            Text(
                text = "Pengaturan",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(top = 8.dp)
            )
        }

        item {
            SettingsList(
                isOwner = profileData.role == UserRole.OWNER,
                onEditProfile = onEditProfile,
                onManageStaff = onManageStaff,
                onChangePassword = onChangePassword,
                onOpenSettings = onOpenSettings
            )
        }

        // Section 6: Logout Button
        item {
            Spacer(modifier = Modifier.height(8.dp))
            LogoutSection(onLogoutClick = onLogoutClick)
            Spacer(modifier = Modifier.height(16.dp))
        }
    }
}

/**
 * Section 1: Profile Header Card
 * Shows avatar, name, role, store name, and status in horizontal layout
 */
@Composable
private fun ProfileHeader(
    profileData: ProfileData,
    onAvatarClick: () -> Unit,
    onEditProfile: () -> Unit,
    onLogoutClick: () -> Unit
) {
    val timestamp = remember(profileData.avatarUrl) { System.currentTimeMillis() }

    val finalImageModel = remember(profileData.avatarUrl) {
        ProfileImageUtils.getFullAvatarUrl(profileData.avatarUrl)
    }

    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onEditProfile() },
        shape = RoundedCornerShape(20.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.2f)
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 0.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            // Avatar with edit badge
            Box(
                modifier = Modifier.size(72.dp)
            ) {
                Surface(
                    modifier = Modifier
                        .size(72.dp)
                        .clickable { onAvatarClick() },
                    shape = CircleShape,
                    color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.5f),
                    border = androidx.compose.foundation.BorderStroke(
                        2.dp,
                        MaterialTheme.colorScheme.primary.copy(alpha = 0.3f)
                    )
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        if (finalImageModel != null) {
                            AsyncImage(
                                model = ImageRequest.Builder(context = LocalContext.current)
                                    .data(finalImageModel)
                                    .crossfade(true)
                                    .diskCachePolicy(CachePolicy.DISABLED)
                                    .memoryCachePolicy(CachePolicy.DISABLED)
                                    .networkCachePolicy(CachePolicy.ENABLED)
                                    .build(),
                                contentDescription = null,
                                contentScale = ContentScale.Crop,
                                placeholder = painterResource(id = R.drawable.ic_profile_placeholder),
                                error = painterResource(id = R.drawable.ic_profile_placeholder),
                                modifier = Modifier.fillMaxSize()
                            )
                        } else {
                            Icon(
                                imageVector = Icons.Default.Person,
                                contentDescription = null,
                                modifier = Modifier.size(36.dp),
                                tint = MaterialTheme.colorScheme.primary
                            )
                        }
                    }
                }

                // Edit badge
                Surface(
                    modifier = Modifier
                        .size(24.dp)
                        .align(Alignment.BottomEnd)
                        .clickable { onAvatarClick() },
                    shape = CircleShape,
                    color = MaterialTheme.colorScheme.primary,
                    shadowElevation = 0.dp
                ) {
                    Icon(
                        imageVector = Icons.Default.Edit,
                        contentDescription = "Edit avatar",
                        modifier = Modifier.padding(4.dp),
                        tint = MaterialTheme.colorScheme.onPrimary
                    )
                }
            }

            Spacer(modifier = Modifier.width(16.dp))

            // User Name, Role, Store Name, and Status Badge
            Column(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.Center
            ) {
                // FlowRow (requires ExperimentalLayoutApi) or simple wrapping strategy
                // Using FlowRow for automatic wrapping if screen is narrow
                @OptIn(ExperimentalLayoutApi::class)
                FlowRow(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    Text(
                        text = profileData.fullName,
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold
                    )
                    Surface(
                        shape = RoundedCornerShape(6.dp),
                        color = MaterialTheme.colorScheme.secondaryContainer
                    ) {
                        Text(
                            text = profileData.role.displayName,
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onSecondaryContainer,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                            fontWeight = FontWeight.SemiBold
                        )
                    }
                }

                Spacer(modifier = Modifier.height(4.dp))

                @OptIn(ExperimentalLayoutApi::class)
                FlowRow(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Icon(
                            imageVector = Icons.Default.Store,
                            contentDescription = null,
                            modifier = Modifier.size(16.dp),
                            tint = MaterialTheme.colorScheme.primary
                        )
                        Spacer(modifier = Modifier.width(4.dp))
                        Text(
                            text = profileData.storeInfo.storeName.orEmpty(),
                            style = MaterialTheme.typography.bodySmall,
                            fontWeight = FontWeight.Medium,
                            color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.8f)
                        )
                    }
                    StatusBadge(isActive = profileData.storeInfo.isActive)
                }
            }

            Spacer(modifier = Modifier.width(8.dp))

            // Logout icon button at the far right
            IconButton(
                onClick = onLogoutClick,
                modifier = Modifier.size(40.dp)
            ) {
                Icon(
                    imageVector = Icons.Default.Logout,
                    contentDescription = "Logout",
                    tint = MaterialTheme.colorScheme.error
                )
            }
        }
    }
}

@Composable
private fun ThemeSettingsDialog(
    themePreferences: com.umar.warunggo.ui.theme.ThemePreferences,
    onThemeModeSelected: (ThemeModeSetting) -> Unit,
    onAccentSelected: (AccentPaletteSetting) -> Unit,
    onDismiss: () -> Unit
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Pengaturan Tema") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Text("Mode tema")
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    ThemeChoiceChip("System", themePreferences.themeMode == ThemeModeSetting.SYSTEM) { onThemeModeSelected(ThemeModeSetting.SYSTEM) }
                    ThemeChoiceChip("Terang", themePreferences.themeMode == ThemeModeSetting.LIGHT) { onThemeModeSelected(ThemeModeSetting.LIGHT) }
                    ThemeChoiceChip("Gelap", themePreferences.themeMode == ThemeModeSetting.DARK) { onThemeModeSelected(ThemeModeSetting.DARK) }
                }

                Text("Warna background")
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    ThemeChoiceChip("Hijau", themePreferences.accentPalette == AccentPaletteSetting.GREEN) { onAccentSelected(AccentPaletteSetting.GREEN) }
                    ThemeChoiceChip("Biru", themePreferences.accentPalette == AccentPaletteSetting.BLUE) { onAccentSelected(AccentPaletteSetting.BLUE) }
                    ThemeChoiceChip("Oranye", themePreferences.accentPalette == AccentPaletteSetting.ORANGE) { onAccentSelected(AccentPaletteSetting.ORANGE) }
                    ThemeChoiceChip("Teal", themePreferences.accentPalette == AccentPaletteSetting.TEAL) { onAccentSelected(AccentPaletteSetting.TEAL) }
                }
            }
        },
        confirmButton = {
            TextButton(onClick = onDismiss) {
                Text("Tutup")
            }
        }
    )
}

@Composable
private fun ThemeChoiceChip(label: String, selected: Boolean, onClick: () -> Unit) {
    AssistChip(
        onClick = onClick,
        label = { Text(label) },
        colors = AssistChipDefaults.assistChipColors(
            containerColor = if (selected) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surfaceVariant,
            labelColor = if (selected) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant
        )
    )
}

/**
 * Status badge showing Active/Inactive
 */
@Composable
private fun StatusBadge(isActive: Boolean) {
    Surface(
        shape = RoundedCornerShape(8.dp),
        color = if (isActive)
            MaterialTheme.colorScheme.tertiaryContainer
        else
            MaterialTheme.colorScheme.errorContainer
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(
                modifier = Modifier
                    .size(6.dp)
                    .clip(CircleShape)
                    .background(
                        if (isActive)
                            MaterialTheme.colorScheme.tertiary
                        else
                            MaterialTheme.colorScheme.error
                    )
            )
            Spacer(modifier = Modifier.width(4.dp))
            Text(
                text = if (isActive) "Aktif" else "Nonaktif",
                style = MaterialTheme.typography.labelSmall,
                fontWeight = FontWeight.Medium,
                color = if (isActive)
                    MaterialTheme.colorScheme.onTertiaryContainer
                else
                    MaterialTheme.colorScheme.onErrorContainer
            )
        }
    }
}

/**
 * Section 2: Business Summary Grid (2x2)
 * Shows products, transactions, revenue, profit
 */
@Composable
private fun BusinessSummaryGrid(
    businessSummary: BusinessSummary,
    onItemClick: (String) -> Unit
) {
    val summaryItems = remember(businessSummary) {
        listOf(
            SummaryItem(
                id = "products",
                icon = Icons.Default.Inventory2,
                title = "Total Produk",
                value = businessSummary.totalProducts.toString(),
                color = Color(0xFF6366F1)
            ),
            SummaryItem(
                id = "transactions",
                icon = Icons.Default.Receipt,
                title = "Total Transaksi",
                value = businessSummary.totalTransactions.toString(),
                color = Color(0xFF8B5CF6)
            ),
            SummaryItem(
                id = "revenue",
                icon = Icons.Default.TrendingUp,
                title = "Omzet Bulan Ini",
                value = businessSummary.getFormattedRevenue(),
                color = Color(0xFF10B981)
            ),
            SummaryItem(
                id = "profit",
                icon = Icons.Default.Paid,
                title = "Laba Bulan Ini",
                value = businessSummary.getFormattedProfit(),
                color = Color(0xFFF59E0B)
            )
        )
    }

    LazyVerticalGrid(
        columns = GridCells.Fixed(2),
        modifier = Modifier.height(300.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        items(summaryItems) { item ->
            SummaryCard(
                item = item,
                onClick = { onItemClick(item.id) }
            )
        }
    }
}

/**
 * Summary card item
 */
private data class SummaryItem(
    val id: String,
    val icon: ImageVector,
    val title: String,
    val value: String,
    val color: Color
)

/**
 * Individual summary card
 */
@Composable
private fun SummaryCard(
    item: SummaryItem,
    onClick: () -> Unit
) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .height(140.dp)
            .clickable { onClick() },
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(16.dp),
            verticalArrangement = Arrangement.SpaceBetween
        ) {
            // Icon
            Surface(
                shape = RoundedCornerShape(12.dp),
                color = item.color.copy(alpha = 0.15f)
            ) {
                Icon(
                    imageVector = item.icon,
                    contentDescription = null,
                    modifier = Modifier
                        .padding(10.dp)
                        .size(24.dp),
                    tint = item.color
                )
            }

            // Title and value
            Column {
                Text(
                    text = item.title,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = item.value,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    maxLines = 1
                )
            }
        }
    }
}

/**
 * Section 3: Store Information Card
 */
@Composable
private fun StoreInfoCard(
    storeInfo: StoreInfo,
    isOwner: Boolean,
    onEditStore: () -> Unit
) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(20.dp)
        ) {
            InfoRow(
                icon = Icons.Default.Store,
                label = "Nama Warung",
                value = storeInfo.getDisplayName()
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.LocationOn,
                label = "Alamat",
                value = storeInfo.getDisplayAddress()
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.Phone,
                label = "Telepon",
                value = storeInfo.getDisplayPhone()
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.Category,
                label = "Kategori Bisnis",
                value = storeInfo.getDisplayCategory()
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.Schedule,
                label = "Jam Operasional",
                value = storeInfo.getDisplayHours()
            )

            if (isOwner){
                Spacer(modifier = Modifier.height(16.dp))

                // Edit button
                Button(
                    onClick = onEditStore,
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp)
                ) {
                    Icon(
                        imageVector = Icons.Default.Edit,
                        contentDescription = null,
                        modifier = Modifier.size(20.dp)
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("Edit Informasi Warung")
                }
            }
        }
    }
}

/**
 * Section 4: Account Information Card
 */
@Composable
private fun AccountInfoCard(profileData: ProfileData) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(20.dp)
        ) {
            InfoRow(
                icon = Icons.Default.Person,
                label = "Nama Lengkap",
                value = profileData.fullName
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.Email,
                label = "Email",
                value = profileData.email
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.Badge,
                label = "Nomor Telepon",
                value = profileData.phone
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.CalendarMonth,
                label = "Bergabung Sejak",
                value = formatDate(profileData.joinDate)
            )

            Divider(modifier = Modifier.padding(vertical = 12.dp))

            InfoRow(
                icon = Icons.Default.AccessTime,
                label = "Login Terakhir",
                value = formatDateTime(profileData.lastLogin)
            )
        }
    }
}

/**
 * Reusable info row with icon, label, and value
 */
@Composable
private fun InfoRow(
    icon: ImageVector,
    label: String,
    value: String
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            modifier = Modifier.size(24.dp),
            tint = MaterialTheme.colorScheme.primary
        )

        Spacer(modifier = Modifier.width(16.dp))

        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = label,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = value,
                style = MaterialTheme.typography.bodyMedium,
                fontWeight = FontWeight.SemiBold
            )
        }
    }
}

/**
 * Section 5: Settings Menu List
 */
@Composable
private fun SettingsList(
    isOwner: Boolean,
    onEditProfile: () -> Unit,
    onManageStaff: () -> Unit,
    onChangePassword: () -> Unit,
    onOpenSettings: (String) -> Unit
) {
    val settingsItems = remember(isOwner) {
        buildList {
            add(SettingsMenuItem("edit_profile", "Edit Profil", Icons.Default.Person))

            // Kelola Staff sejajar tepat di bawah Edit Profil (khusus owner).
            if (isOwner) {
                add(SettingsMenuItem("staff", "Kelola Staff", Icons.Default.Group))
            }

            add(SettingsMenuItem("password", "Ubah Password", Icons.Default.Lock))
            add(SettingsMenuItem("notifications", "Notifikasi", Icons.Default.Notifications))
            add(SettingsMenuItem("theme", "Tema", Icons.Default.Palette))
            add(SettingsMenuItem("help", "Bantuan", Icons.Default.Help))
            add(SettingsMenuItem("about", "Tentang Aplikasi", Icons.Default.Info))
        }
    }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(modifier = Modifier.fillMaxWidth()) {
            settingsItems.forEachIndexed { index, item ->


                SettingsItem(
                    icon = item.icon,
                    title = item.title,
                    onClick = {
                        when (item.id) {
                            "edit_profile" -> onEditProfile()
                            "staff" -> onManageStaff()
                            "password" -> onChangePassword()
                            else -> onOpenSettings(item.id)
                        }
                    }
                )

                if (index < settingsItems.size - 1) {
                    Divider(
                        modifier = Modifier.padding(horizontal = 20.dp),
                        color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.5f)
                    )
                }
            }
        }
    }
}

/**
 * Individual settings menu item
 */
@Composable
private fun SettingsItem(
    icon: ImageVector,
    title: String,
    onClick: () -> Unit
) {
    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onClick() },
        color = Color.Transparent
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 20.dp, vertical = 16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(
                imageVector = icon,
                contentDescription = null,
                modifier = Modifier.size(24.dp),
                tint = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f)
            )

            Spacer(modifier = Modifier.width(16.dp))

            Text(
                text = title,
                style = MaterialTheme.typography.bodyLarge,
                modifier = Modifier.weight(1f)
            )

            Icon(
                imageVector = Icons.Default.ChevronRight,
                contentDescription = null,
                modifier = Modifier.size(24.dp),
                tint = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.4f)
            )
        }
    }
}

/**
 * Section 6: Logout Action Button
 */
@Composable
private fun LogoutSection(onLogoutClick: () -> Unit) {
    OutlinedButton(
        onClick = onLogoutClick,
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(12.dp),
        colors = ButtonDefaults.outlinedButtonColors(
            containerColor = MaterialTheme.colorScheme.errorContainer.copy(alpha = 0.1f),
            contentColor = MaterialTheme.colorScheme.error
        ),
        border = androidx.compose.foundation.BorderStroke(
            1.dp,
            MaterialTheme.colorScheme.error.copy(alpha = 0.5f)
        )
    ) {
        Icon(
            imageVector = Icons.Default.Logout,
            contentDescription = null,
            modifier = Modifier.size(20.dp)
        )
        Spacer(modifier = Modifier.width(8.dp))
        Text(
            text = "Logout",
            style = MaterialTheme.typography.bodyLarge,
            fontWeight = FontWeight.SemiBold
        )
    }
}

/**
 * Logout confirmation dialog
 */
@Composable
private fun LogoutConfirmationDialog(
    onConfirm: () -> Unit,
    onDismiss: () -> Unit
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        icon = {
            Icon(
                imageVector = Icons.Default.Logout,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.error
            )
        },
        title = {
            Text(
                text = "Konfirmasi Logout",
                style = MaterialTheme.typography.titleLarge
            )
        },
        text = {
            Text(
                text = "Apakah Anda yakin ingin keluar dari aplikasi?",
                style = MaterialTheme.typography.bodyMedium
            )
        },
        confirmButton = {
            Button(
                onClick = onConfirm,
                colors = ButtonDefaults.buttonColors(
                    containerColor = MaterialTheme.colorScheme.error
                )
            ) {
                Text("Ya, Logout")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Batal")
            }
        }
    )
}

/**
 * Image picker dialog (placeholder)
 */
@Composable
private fun ImagePickerDialog(
    onImageSelected: (String) -> Unit,
    onDismiss: () -> Unit
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        icon = {
            Icon(
                imageVector = Icons.Default.CameraAlt,
                contentDescription = null
            )
        },
        title = {
            Text("Pilih Foto Profil")
        },
        text = {
            Column {
                TextButton(
                    onClick = {
                        // TODO: Open camera
                        onImageSelected("camera://image_uri")
                    },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Icon(Icons.Default.CameraAlt, null)
                    Spacer(Modifier.width(8.dp))
                    Text("Ambil Foto")
                }

                TextButton(
                    onClick = {
                        // TODO: Open gallery
                        onImageSelected("gallery://image_uri")
                    },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Icon(Icons.Default.PhotoLibrary, null)
                    Spacer(Modifier.width(8.dp))
                    Text("Pilih dari Galeri")
                }
            }
        },
        confirmButton = {},
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Batal")
            }
        }
    )
}

/**
 * Loading state
 */
@Composable
private fun LoadingState() {
    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.Center
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            CircularProgressIndicator()
            Spacer(modifier = Modifier.height(16.dp))
            Text(
                text = "Memuat profil...",
                style = MaterialTheme.typography.bodyMedium
            )
        }
    }
}

/**
 * Error state
 */
@Composable
private fun ErrorState(
    message: String,
    onRetry: () -> Unit
) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .padding(32.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Icon(
                imageVector = Icons.Default.ErrorOutline,
                contentDescription = null,
                modifier = Modifier.size(64.dp),
                tint = MaterialTheme.colorScheme.error
            )
            Spacer(modifier = Modifier.height(16.dp))
            Text(
                text = message,
                style = MaterialTheme.typography.bodyLarge,
                textAlign = TextAlign.Center
            )
            Spacer(modifier = Modifier.height(16.dp))
            Button(onClick = onRetry) {
                Icon(Icons.Default.Refresh, null)
                Spacer(Modifier.width(8.dp))
                Text("Coba Lagi")
            }
        }
    }
}

/**
 * Format date to readable string
 */
private fun formatDate(timestamp: Long): String {
    val sdf = SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID"))
    return sdf.format(Date(timestamp))
}

/**
 * Format date time to readable string
 */
private fun formatDateTime(timestamp: Long): String {
    val sdf = SimpleDateFormat("dd MMM yyyy, HH:mm", Locale("id", "ID"))
    return sdf.format(Date(timestamp))
}

// ============================================
// PREVIEW SECTION
// ============================================

@Preview(showBackground = true, showSystemUi = true)
@Composable
private fun ProfileScreenPreview() {
    WarungGoTheme {
        ProfileScreen()
    }
}

@Preview(showBackground = true, showSystemUi = true, uiMode = android.content.res.Configuration.UI_MODE_NIGHT_YES)
@Composable
private fun ProfileScreenDarkPreview() {
    WarungGoTheme {
        ProfileScreen()
    }
}

@Preview(showBackground = true)
@Composable
private fun ProfileHeaderPreview() {
    WarungGoTheme {
        ProfileHeader(
            profileData = ProfileData(
                id = "1",
                fullName = "Umar Ahmad Fauzi",
                email = "umar@warunggo.com",
                phone = "08123456789",
                role = UserRole.OWNER,
                avatarUrl = null,
                joinDate = System.currentTimeMillis(),
                lastLogin = System.currentTimeMillis(),
                storeInfo = StoreInfo(
                    storeName = "Warung Berkah Jaya",
                    address = "Jl. Merdeka No. 123",
                    phone = "0227654321",
                    category = "Toko Kelontong",
                    operationalHours = "07:00 - 22:00",
                    isActive = true
                )
            ),
            onAvatarClick = {},
            onEditProfile = {},
            onLogoutClick = {}
        )
    }
}
