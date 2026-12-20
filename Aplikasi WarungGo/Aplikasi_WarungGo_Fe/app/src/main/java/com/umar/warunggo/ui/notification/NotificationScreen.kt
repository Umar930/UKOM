package com.umar.warunggo.ui.notification

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.data.model.Notification
import com.umar.warunggo.data.model.NotificationType
import com.umar.warunggo.data.model.NotificationTypeFilter
import com.umar.warunggo.ui.components.AppTextField
import com.umar.warunggo.ui.components.DropdownField
import com.umar.warunggo.ui.theme.*
import kotlinx.coroutines.delay
import java.util.Calendar

private val MONTH_NAMES = listOf(
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
)

/**
 * Notification Screen
 * - Filter tipe / bulan-tahun / rentang waktu
 * - 10 notifikasi per halaman (terbaru di halaman pertama)
 * - Label waktu real-time
 * - Notifikasi belum dibaca dipisahkan dari yang sudah dibaca
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun NotificationScreen(
    viewModel: NotificationViewModel = viewModel(),
    onBackClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val uiState by viewModel.uiState.collectAsStateWithLifecycle()

    // Label waktu real-time: diperbarui tiap 30 detik.
    var nowMillis by remember { mutableStateOf(System.currentTimeMillis()) }
    LaunchedEffect(Unit) {
        while (true) {
            delay(30_000L)
            nowMillis = System.currentTimeMillis()
        }
    }

    Scaffold(
        modifier = modifier,
        topBar = {
            TopAppBar(
                title = { Text(text = "Notifikasi", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBackClick) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                },
                actions = {
                    IconButton(onClick = viewModel::openFilterSheet) {
                        BadgedBox(badge = {
                            if (uiState.hasActiveFilter) Badge(containerColor = MaterialTheme.colorScheme.error)
                        }) {
                            Icon(Icons.Filled.FilterList, contentDescription = "Filter notifikasi")
                        }
                    }
                    TextButton(
                        onClick = { viewModel.markAllAsRead() },
                        enabled = uiState.unreadCount > 0
                    ) {
                        Text(text = "Tandai Semua", color = PrimaryGreen)
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface,
                    titleContentColor = MaterialTheme.colorScheme.onSurface
                )
            )
        },
        containerColor = MaterialTheme.colorScheme.background
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
        ) {
            FilterSummary(uiState = uiState, onReset = viewModel::resetFilters)

            when {
                uiState.isLoading && uiState.notifications.isEmpty() -> {
                    Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator(color = MaterialTheme.colorScheme.primary)
                    }
                }

                uiState.error != null && uiState.notifications.isEmpty() -> {
                    Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Icon(
                                imageVector = Icons.Filled.WifiOff,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.size(56.dp)
                            )
                            Spacer(Modifier.height(12.dp))
                            Text(
                                text = uiState.error!!,
                                color = MaterialTheme.colorScheme.error,
                                textAlign = TextAlign.Center,
                                modifier = Modifier.padding(horizontal = 24.dp)
                            )
                            Spacer(Modifier.height(12.dp))
                            Button(onClick = { viewModel.loadNotifications(1) }) { Text("Coba Lagi") }
                        }
                    }
                }

                uiState.notifications.isEmpty() -> {
                    Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Icon(
                                imageVector = Icons.Filled.NotificationsOff,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.size(64.dp)
                            )
                            Spacer(Modifier.height(16.dp))
                            Text(
                                text = if (uiState.hasActiveFilter) {
                                    "Tidak ada notifikasi pada filter ini"
                                } else {
                                    "Tidak ada notifikasi"
                                },
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                fontSize = 16.sp
                            )
                            if (uiState.hasActiveFilter) {
                                Spacer(Modifier.height(12.dp))
                                OutlinedButton(onClick = viewModel::resetFilters) { Text("Reset Filter") }
                            }
                        }
                    }
                }

                else -> {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        val unreadNotifications = uiState.notifications.filter { !it.isRead }
                        val readNotifications = uiState.notifications.filter { it.isRead }

                        if (unreadNotifications.isNotEmpty()) {
                            item {
                                SectionLabel("Belum Dibaca (${unreadNotifications.size})")
                            }

                            items(unreadNotifications, key = { "unread-${it.id}" }) { notification ->
                                NotificationCard(
                                    notification = notification,
                                    nowMillis = nowMillis,
                                    onMarkAsRead = { viewModel.markNotificationAsRead(notification.id) }
                                )
                            }
                        }

                        if (readNotifications.isNotEmpty()) {
                            item {
                                if (unreadNotifications.isNotEmpty()) {
                                    Spacer(Modifier.height(8.dp))
                                }
                                SectionLabel(if (unreadNotifications.isEmpty()) "Notifikasi" else "Sudah Dibaca")
                            }

                            items(readNotifications, key = { "read-${it.id}" }) { notification ->
                                NotificationCard(
                                    notification = notification,
                                    nowMillis = nowMillis,
                                    onMarkAsRead = { }
                                )
                            }
                        }

                        item { PaginationBar(uiState, viewModel) }
                    }
                }
            }
        }
    }

    if (uiState.showFilterSheet) {
        NotificationFilterSheet(
            uiState = uiState,
            onDismiss = viewModel::closeFilterSheet,
            onSelectType = viewModel::selectFilterType,
            onSelectMonth = viewModel::selectFilterMonth,
            onSelectYear = viewModel::selectFilterYear,
            onTimeFromChanged = viewModel::updateFilterTimeFrom,
            onTimeToChanged = viewModel::updateFilterTimeTo,
            onApply = viewModel::applyFilters,
            onReset = viewModel::resetFilters
        )
    }
}

@Composable
private fun SectionLabel(text: String) {
    Text(
        text = text,
        fontSize = 14.sp,
        fontWeight = FontWeight.SemiBold,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(bottom = 4.dp)
    )
}

@Composable
private fun FilterSummary(uiState: NotificationUiState, onReset: () -> Unit) {
    if (!uiState.hasActiveFilter) return

    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 8.dp),
        color = MaterialTheme.colorScheme.secondaryContainer.copy(alpha = 0.4f),
        shape = RoundedCornerShape(10.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(
                imageVector = Icons.Filled.FilterAlt,
                contentDescription = null,
                modifier = Modifier.size(16.dp),
                tint = MaterialTheme.colorScheme.onSecondaryContainer
            )
            Spacer(Modifier.width(8.dp))
            Text(
                text = buildString {
                    append(uiState.filterType.label)
                    if (uiState.filterMonth != null) {
                        append(" • ${MONTH_NAMES[(uiState.filterMonth ?: 1) - 1]} ${uiState.filterYear ?: ""}")
                    }
                    if (uiState.filterTimeFrom.isNotBlank() || uiState.filterTimeTo.isNotBlank()) {
                        append(" • ${uiState.filterTimeFrom.ifBlank { "00:00" }}–${uiState.filterTimeTo.ifBlank { "23:59" }}")
                    }
                },
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSecondaryContainer,
                modifier = Modifier.weight(1f)
            )
            Text(
                text = "Reset",
                fontSize = 12.sp,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.primary,
                modifier = Modifier.clickable { onReset() }
            )
        }
    }
}

@Composable
private fun PaginationBar(uiState: NotificationUiState, viewModel: NotificationViewModel) {
    if (uiState.lastPage <= 1) return

    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(top = 8.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        OutlinedButton(
            onClick = viewModel::previousPage,
            enabled = uiState.currentPage > 1
        ) { Text("Sebelumnya") }

        Text(
            text = "Halaman ${uiState.currentPage} dari ${uiState.lastPage}",
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        OutlinedButton(
            onClick = viewModel::nextPage,
            enabled = uiState.currentPage < uiState.lastPage
        ) { Text("Berikutnya") }
    }
}

@Composable
private fun NotificationCard(
    notification: Notification,
    nowMillis: Long,
    onMarkAsRead: () -> Unit
) {
    val accent = notificationAccentColor(notification)

    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { if (!notification.isRead) onMarkAsRead() },
        shape = RoundedCornerShape(12.dp),
        colors = CardDefaults.cardColors(
            containerColor = if (notification.isRead) {
                MaterialTheme.colorScheme.surface
            } else {
                MaterialTheme.colorScheme.surfaceVariant
            }
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = if (notification.isRead) 0.dp else 2.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(44.dp)
                    .clip(CircleShape)
                    .background(accent.copy(alpha = 0.15f)),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = notificationIcon(notification),
                    contentDescription = null,
                    tint = accent,
                    modifier = Modifier.size(22.dp)
                )
            }

            Column(modifier = Modifier.weight(1f)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        text = notification.title,
                        fontSize = 15.sp,
                        fontWeight = if (notification.isRead) FontWeight.Normal else FontWeight.Bold,
                        color = MaterialTheme.colorScheme.onSurface,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )

                    if (!notification.isRead) {
                        Spacer(Modifier.width(8.dp))
                        Box(
                            modifier = Modifier
                                .size(8.dp)
                                .clip(CircleShape)
                                .background(MaterialTheme.colorScheme.error)
                        )
                    }
                }

                Spacer(modifier = Modifier.height(4.dp))

                Text(
                    text = notification.message,
                    fontSize = 13.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis
                )

                Spacer(modifier = Modifier.height(8.dp))

                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = notification.type.displayName,
                        fontSize = 10.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = accent
                    )
                    Text(
                        text = " • ",
                        fontSize = 10.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    Text(
                        text = notification.getFormattedTime(nowMillis),
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }
    }
}

/** Ikon menyesuaikan kondisi/tipe notifikasi dari backend. */
private fun notificationIcon(notification: Notification): ImageVector {
    return when (notification.rawType?.lowercase()) {
        "product_alert" -> {
            val status = notification.data?.get("status")?.toString()?.lowercase().orEmpty()
            if (status.contains("habis")) Icons.Filled.RemoveShoppingCart else Icons.Filled.Inventory2
        }
        "new_order" -> Icons.Filled.ShoppingBag
        "user_alert" -> {
            val action = notification.data?.get("action")?.toString()?.lowercase().orEmpty()
            if (action.equals("deleted", true)) Icons.Filled.PersonRemove else Icons.Filled.PersonAdd
        }
        "transaction" -> {
            val status = notification.data?.get("status")?.toString()?.lowercase().orEmpty()
            when {
                status.contains("lunas") || status.contains("berhasil") -> Icons.Filled.Payments
                status.contains("batal") || status.contains("gagal") -> Icons.Filled.Cancel
                else -> Icons.Filled.ReceiptLong
            }
        }
        else -> when (notification.type) {
            NotificationType.LOW_STOCK -> Icons.Filled.Inventory2
            NotificationType.NEW_ORDER -> Icons.Filled.ShoppingBag
            NotificationType.TRANSACTION -> Icons.Filled.ReceiptLong
            NotificationType.USER -> Icons.Filled.PersonAdd
            NotificationType.EXPENSE -> Icons.Filled.Receipt
            NotificationType.REPORT -> Icons.Filled.Analytics
            NotificationType.SYSTEM -> Icons.Filled.Info
            NotificationType.OTHER -> Icons.Filled.Notifications
        }
    }
}

private fun notificationAccentColor(notification: Notification): Color {
    return when (notification.rawType?.lowercase()) {
        "product_alert" -> {
            val status = notification.data?.get("status")?.toString()?.lowercase().orEmpty()
            if (status.contains("habis")) DangerRed else WarningYellow
        }
        "new_order" -> SuccessGreen
        "user_alert" -> InfoBlue
        "transaction" -> {
            val status = notification.data?.get("status")?.toString()?.lowercase().orEmpty()
            when {
                status.contains("batal") || status.contains("gagal") -> DangerRed
                status.contains("lunas") || status.contains("berhasil") -> SuccessGreen
                else -> InfoBlue
            }
        }
        else -> when (notification.type) {
            NotificationType.LOW_STOCK -> WarningYellow
            NotificationType.NEW_ORDER -> SuccessGreen
            NotificationType.TRANSACTION -> InfoBlue
            NotificationType.USER -> InfoBlue
            NotificationType.EXPENSE -> DangerRed
            NotificationType.REPORT -> InfoBlue
            NotificationType.SYSTEM -> PrimaryGreen
            NotificationType.OTHER -> TextSecondary
        }
    }
}

/** Bottom sheet filter notifikasi. */
@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
private fun NotificationFilterSheet(
    uiState: NotificationUiState,
    onDismiss: () -> Unit,
    onSelectType: (NotificationTypeFilter) -> Unit,
    onSelectMonth: (Int?) -> Unit,
    onSelectYear: (Int?) -> Unit,
    onTimeFromChanged: (String) -> Unit,
    onTimeToChanged: (String) -> Unit,
    onApply: () -> Unit,
    onReset: () -> Unit
) {
    val currentYear = remember { Calendar.getInstance().get(Calendar.YEAR) }

    val monthOptions = remember { listOf<Int?>(null) + (1..12).toList() }
    val yearOptions = remember { listOf<Int?>(null) + (currentYear downTo currentYear - 3).toList() }

    var monthExpanded by remember { mutableStateOf(false) }
    var yearExpanded by remember { mutableStateOf(false) }

    ModalBottomSheet(onDismissRequest = onDismiss) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 20.dp)
                .padding(bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            Text("Filter Notifikasi", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)

            // 1. Tipe notifikasi
            Text("Tipe Notifikasi", style = MaterialTheme.typography.labelLarge)
            FlowRow(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                NotificationTypeFilter.options.forEach { option ->
                    FilterChip(
                        selected = uiState.filterType.apiValue == option.apiValue,
                        onClick = { onSelectType(option) },
                        label = { Text(option.label, fontSize = 12.sp) }
                    )
                }
            }

            // 2. Bulan & tahun
            Text("Rentang Bulan / Tahun", style = MaterialTheme.typography.labelLarge)
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                DropdownField(
                    value = uiState.filterMonth,
                    options = monthOptions,
                    onValueChange = { onSelectMonth(it) },
                    label = "Bulan",
                    optionLabel = { month -> month?.let { MONTH_NAMES[it - 1] } ?: "Semua Bulan" },
                    expanded = monthExpanded,
                    onExpandedChange = { monthExpanded = it },
                    modifier = Modifier.weight(1f)
                )

                DropdownField(
                    value = uiState.filterYear,
                    options = yearOptions,
                    onValueChange = { onSelectYear(it) },
                    label = "Tahun",
                    optionLabel = { year -> year?.toString() ?: "Semua Tahun" },
                    expanded = yearExpanded,
                    onExpandedChange = { yearExpanded = it },
                    modifier = Modifier.weight(1f)
                )
            }

            // 3. Rentang waktu
            Text("Rentang Waktu (HH:mm)", style = MaterialTheme.typography.labelLarge)
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                AppTextField(
                    value = uiState.filterTimeFrom,
                    onValueChange = onTimeFromChanged,
                    label = "Dari",
                    placeholder = "08:00",
                    keyboardType = KeyboardType.Number,
                    modifier = Modifier.weight(1f)
                )
                AppTextField(
                    value = uiState.filterTimeTo,
                    onValueChange = onTimeToChanged,
                    label = "Sampai",
                    placeholder = "21:00",
                    keyboardType = KeyboardType.Number,
                    modifier = Modifier.weight(1f)
                )
            }

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedButton(
                    onClick = onReset,
                    modifier = Modifier.weight(1f)
                ) { Text("Reset") }

                Button(
                    onClick = onApply,
                    modifier = Modifier.weight(1f)
                ) { Text("Terapkan") }
            }
        }
    }
}
