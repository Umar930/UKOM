package com.umar.warunggo.ui.transaction

import android.content.Intent
import android.net.Uri
import androidx.compose.animation.*
import androidx.compose.animation.core.tween
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import coil.compose.AsyncImage
import com.umar.warunggo.R
import com.umar.warunggo.data.model.PaymentMethodEnum
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.ui.components.CartItemRow
import com.umar.warunggo.ui.components.ReceiptDialog
import com.umar.warunggo.ui.components.header.PageHeader
import com.umar.warunggo.ui.transaction.components.DiscountInputCard
import com.umar.warunggo.ui.transaction.components.ProductFilterSheet
import com.umar.warunggo.ui.transaction.components.TaxInputCard
import com.umar.warunggo.utils.CustomTabHelper
import com.umar.warunggo.data.model.CartItem

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TransactionScreen(
    viewModel: TransactionViewModel = viewModel(),
    onNavigateToHistory: () -> Unit = {},
    onNavigateToSettings: () -> Unit = {},
    onNotificationClick: () -> Unit = {},
    onProfileClick: () -> Unit = {}
) {
    val uiState by viewModel.uiState.collectAsStateWithLifecycle()
    val snackbarHostState = remember { SnackbarHostState() }
    val context = LocalContext.current

    // Event Pembukaan Tab/Browser Midtrans
    val openUrlEvent by viewModel.openCustomTabEvent.collectAsStateWithLifecycle(initialValue = null)

    // State Kontrol Modal Bottom Sheet Metode Pembayaran
    var showPaymentOptionSheet by remember { mutableStateOf(false) }

    var bulkInputProduct by remember { mutableStateOf<Product?>(null) }

    LaunchedEffect(openUrlEvent) {
        openUrlEvent?.let { url ->
            CustomTabHelper.openUrl(context, url)
            viewModel.clearCustomTabEvent()
        }
    }

    LaunchedEffect(uiState.errorMessage) {
        uiState.errorMessage?.let { message ->
            snackbarHostState.showSnackbar(
                message = message,
                duration = SnackbarDuration.Short
            )
            viewModel.clearError()
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        bulkInputProduct?.let { product ->
            val currentQty = uiState.cartItems.find { it.product.id == product.id }?.quantity ?: 0.0
            BulkQuantityDialog(
                product = product,
                initialQuantity = currentQty,
                onConfirm = { newQty ->
                    viewModel.setCustomQuantity(product, newQty)
                    bulkInputProduct = null
                },
                onDismiss = { bulkInputProduct = null }
            )
        }
        Column(modifier = Modifier.fillMaxSize()) {
            PageHeader(
                pageName = "Transaksi",
                onNotificationClick = onNotificationClick,
                onProfileClick = onProfileClick
            )

            Scaffold(
                topBar = {
                    TransactionTopBar(
                        storeName = uiState.storeName.orEmpty(),
                        onHistoryClick = onNavigateToHistory,
                        onFilterClick = { viewModel.showFilterSheet() },
                        hasActiveFilter = uiState.hasActiveFilter()
                    )
                },
                snackbarHost = { SnackbarHost(snackbarHostState) }
            ) { paddingValues ->
                LazyColumn(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(paddingValues),
                    contentPadding = PaddingValues(
                        bottom = if (!uiState.isCartEmpty()) 260.dp else 24.dp
                    )
                ) {
                    // Search Bar
                    item {
                        SearchSection(
                            searchQuery = uiState.searchQuery,
                            onSearchChange = { viewModel.updateSearchQuery(it) },
                            isSearching = uiState.isSearching
                        )
                    }

                    // Quick Actions
                    item {
                        QuickActionsRow(
                            isBestSellerMode = uiState.isBestSellerMode,
                            onFavoriteClick = { viewModel.toggleBestSellerMode() },
                            onBundleClick = { /* Filter bundle */ }
                        )
                    }

                    // Section Title Katalog
                    item {
                        Text(
                            text = when {
                                uiState.isBestSellerMode -> "Produk Terlaris"
                                uiState.searchQuery.isNotBlank() -> "Hasil Pencarian"
                                else -> "Daftar Produk"
                            },
                            style = MaterialTheme.typography.titleMedium,
                            fontWeight = FontWeight.Bold,
                            modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)
                        )
                    }

                    // Loading produk terlaris
                    if (uiState.isBestSellerMode && uiState.isBestSellerLoading) {
                        item {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = 16.dp, vertical = 8.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                CircularProgressIndicator(
                                    modifier = Modifier.size(16.dp),
                                    strokeWidth = 2.dp
                                )
                                Spacer(modifier = Modifier.width(8.dp))
                                Text(
                                    text = "Memuat produk terlaris...",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                    }

                    // List Produk
                    if (uiState.filteredProducts.isEmpty()) {
                        item {
                            Column(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(vertical = 48.dp, horizontal = 16.dp),
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                Icon(
                                    imageVector = Icons.Default.Inventory2,
                                    contentDescription = null,
                                    modifier = Modifier.size(48.dp),
                                    tint = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.4f)
                                )
                                Spacer(modifier = Modifier.height(8.dp))
                                Text(
                                    text = if (uiState.isBestSellerMode) {
                                        "Belum ada data produk terlaris"
                                    } else {
                                        "Produk tidak ditemukan"
                                    },
                                    style = MaterialTheme.typography.bodyLarge,
                                    color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
                                )
                            }
                        }
                    } else {
                        items(uiState.filteredProducts, key = { it.id }) { product ->
                            val cartItem = uiState.cartItems.find { it.product.id == product.id }
                            ProductItem(
                                product = product,
                                cartItem = cartItem,
                                onAddToCart = {
                                    if (product.isBulkUnit) {
                                        bulkInputProduct = product
                                    } else {
                                        viewModel.addToCart(product)
                                    }
                                },
                                onEditBulkQty = { bulkInputProduct = product },
                                onIncrease = { viewModel.increaseQuantity(product.id) },
                                onDecrease = { viewModel.decreaseQuantity(product.id) }
                            )
                        }
                    }
                }
            }
        }

        // =====================
        // BOTTOM FLOATING CARD
        // =====================
        AnimatedVisibility(
            visible = !uiState.isCartEmpty(),
            enter = slideInVertically(
                initialOffsetY = { it },
                animationSpec = tween(durationMillis = 350)
            ) + fadeIn(),
            exit = slideOutVertically(
                targetOffsetY = { it },
                animationSpec = tween(durationMillis = 300)
            ) + fadeOut(),
            modifier = Modifier.align(Alignment.BottomCenter)
        ) {
            BottomCartCard(
                uiState = uiState,
                onIncreaseQty = { viewModel.increaseQuantity(it) },
                onDecreaseQty = { viewModel.decreaseQuantity(it) },
                onRemoveItem = { viewModel.removeFromCart(it) },
                onDiscountChange = { amount -> viewModel.updateDiscount(amount.toDoubleOrNull() ?: 0.0) },
                onDiscountPercentageChange = { pct -> viewModel.updateDiscountPercentage(pct.toDoubleOrNull() ?: 0.0) },
                onTaxToggle = { enabled -> viewModel.toggleTax(enabled) },
                onTaxPercentageChange = { pct -> viewModel.updateTaxPercentage(pct.toDoubleOrNull() ?: 10.0) },
                onCheckoutClick = { showPaymentOptionSheet = true },
                onEditBulkQty = { bulkInputProduct = it }
            )
        }

        // ==========================================
        // MODAL SHEET: FILTER PRODUK
        // ==========================================
        if (uiState.showFilterSheet) {
            ProductFilterSheet(
                uiState = uiState,
                onSelectCategory = { viewModel.selectCategoryFilter(it) },
                onSelectUnit = { viewModel.selectUnitFilter(it) },
                onSelectSort = { viewModel.selectSortOption(it) },
                onReset = { viewModel.resetFilters() },
                onDismiss = { viewModel.hideFilterSheet() }
            )
        }

        // ==========================================
        // MODAL SHEET: PILIH METODE PEMBAYARAN
        // ==========================================
        if (showPaymentOptionSheet) {
            PaymentMethodBottomSheet(
                uiState = uiState,
                onSelectDirectMethod = { viewModel.selectDirectPaymentMethod(it) },
                onPaidAmountChange = { viewModel.updatePaidAmount(it) },
                onSetExactAmount = { viewModel.setExactAmount() },
                onProcessDirectPay = {
                    showPaymentOptionSheet = false
                    viewModel.processDirectPayment()
                },
                onProcessOnlinePay = {
                    showPaymentOptionSheet = false
                    viewModel.processOnlinePayment()
                },
                onDismiss = { showPaymentOptionSheet = false }
            )
        }

        // Receipt Dialog
        if (uiState.showReceiptDialog && uiState.completedTransaction != null) {
            ReceiptDialog(
                transaction = uiState.completedTransaction!!,
                // Nama warung tempat transaksi ini dibuat.
                storeName = com.umar.warunggo.utils.StoreNameResolver.resolve(),
                onDismiss = { viewModel.hideReceiptDialog() },
                onPrint = { /* TODO: Print */ },
                onShare = { /* TODO: Share */ },
                onNewTransaction = { viewModel.resetTransaction() }
            )
        }
    }
}

/**
 * Format angka kuantitas untuk stepper "- 1 +" (tanpa satuan).
 */
private fun formatStepperQuantity(quantity: Double): String {
    return if (quantity % 1.0 == 0.0) {
        quantity.toInt().toString()
    } else {
        String.format(java.util.Locale.US, "%.2f", quantity).trimEnd('0').trimEnd('.')
    }
}

/**
 * Item Produk dengan badge quantity & tombol tambah dan kurang
 */
@Composable
private fun ProductItem(
    product: Product,
    cartItem: CartItem?,
    onAddToCart: () -> Unit,
    onEditBulkQty: () -> Unit,
    onIncrease: () -> Unit,
    onDecrease: () -> Unit
) {
    val quantityInCart = cartItem?.quantity ?: 0.0
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 5.dp),
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surface
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            // Gambar produk (sama seperti halaman Produk)
            AsyncImage(
                model = product.fullImageUrl,
                contentDescription = product.name,
                modifier = Modifier
                    .size(56.dp)
                    .clip(RoundedCornerShape(10.dp)),
                contentScale = ContentScale.Crop,
                error = painterResource(id = R.drawable.ic_placeholder_product),
                placeholder = painterResource(id = R.drawable.ic_placeholder_product)
            )

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = product.name,
                        style = MaterialTheme.typography.bodyLarge,
                        fontWeight = FontWeight.SemiBold,
                        modifier = Modifier.weight(1f, fill = false)
                    )
                    Spacer(modifier = Modifier.width(6.dp))
                    Surface(
                        shape = RoundedCornerShape(6.dp),
                        color = MaterialTheme.colorScheme.secondaryContainer
                    ) {
                        Text(
                            text = product.unitSymbol,
                            style = MaterialTheme.typography.labelSmall,
                            fontWeight = FontWeight.Medium,
                            color = MaterialTheme.colorScheme.onSecondaryContainer,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                        )
                    }
                }
                Text(
                    text = product.category.displayName,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = product.formattedPriceWithUnit,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.primary
                )
            }

            // Tombol Tambah / Counter Qty
            if (quantityInCart == 0.0) {
                FilledIconButton(
                    onClick = onAddToCart,
                    shape = CircleShape,
                    modifier = Modifier.size(40.dp)
                ) {
                    Icon(
                        imageVector = Icons.Default.Add,
                        contentDescription = "Tambah ke keranjang",
                        modifier = Modifier.size(20.dp)
                    )
                }
            } else if (product.isBulkUnit) {
                // Untuk barang curah (kg/g/L/ml), klik untuk ubah bobot/takaran
                OutlinedButton(
                    onClick = onEditBulkQty,
                    shape = RoundedCornerShape(8.dp),
                    contentPadding = PaddingValues(horizontal = 10.dp, vertical = 6.dp),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary)
                ) {
                    Text(
                        text = cartItem?.getFormattedQuantityWithUnit() ?: "",
                        fontWeight = FontWeight.Bold,
                        color = MaterialTheme.colorScheme.primary
                    )
                    Spacer(modifier = Modifier.width(4.dp))
                    Icon(Icons.Default.Edit, contentDescription = "Ubah Takaran", modifier = Modifier.size(14.dp))
                }
            } else {
                // Untuk barang satuan/kemasan (botol/pcs/sachet), gunakan tombol - / +
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier
                        .clip(RoundedCornerShape(8.dp))
                        .background(MaterialTheme.colorScheme.primaryContainer)
                        .padding(horizontal = 4.dp, vertical = 2.dp)
                ) {
                    IconButton(onClick = onDecrease, modifier = Modifier.size(28.dp)) {
                        Icon(
                            imageVector = if (quantityInCart <= 1.0) Icons.Default.Delete else Icons.Default.Remove,
                            contentDescription = "Kurang",
                            tint = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.size(16.dp)
                        )
                    }
                    Text(
                        text = formatStepperQuantity(cartItem?.quantity ?: 0.0),
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Bold,
                        color = MaterialTheme.colorScheme.primary,
                        modifier = Modifier
                            .widthIn(min = 20.dp)
                            .padding(horizontal = 4.dp),
                        textAlign = TextAlign.Center,
                        maxLines = 1
                    )
                    IconButton(onClick = onIncrease, modifier = Modifier.size(28.dp)) {
                        Icon(
                            imageVector = Icons.Default.Add,
                            contentDescription = "Tambah",
                            tint = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.size(16.dp)
                        )
                    }
                }
            }
        }
    }
}

/**
 * Card Ringkasan Keranjang (Floating Cart Panel)
 */
@Composable
private fun BottomCartCard(
    uiState: TransactionUiState,
    onIncreaseQty: (String) -> Unit,
    onDecreaseQty: (String) -> Unit,
    onRemoveItem: (String) -> Unit,
    onDiscountChange: (String) -> Unit,
    onDiscountPercentageChange: (String) -> Unit,
    onTaxToggle: (Boolean) -> Unit,
    onTaxPercentageChange: (String) -> Unit,
    onCheckoutClick: () -> Unit,
    onEditBulkQty: (Product) -> Unit
) {
    var isExpandedDetails by remember { mutableStateOf(false) }

    Surface(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(topStart = 20.dp, topEnd = 20.dp),
        color = MaterialTheme.colorScheme.surface,
        shadowElevation = 16.dp,
        tonalElevation = 6.dp
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 14.dp)
        ) {
            // Drag handle / expand toggle
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .clickable { isExpandedDetails = !isExpandedDetails },
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Badge(
                        containerColor = MaterialTheme.colorScheme.primary,
                        contentColor = MaterialTheme.colorScheme.onPrimary
                    ) {
                        Text(
                            text = "${uiState.getTotalItemCount()}",
                            fontWeight = FontWeight.Bold,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                        )
                    }
                    Spacer(modifier = Modifier.width(10.dp))
                    Text(
                        text = "Ringkasan Pesanan",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold
                    )
                }

                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = if (isExpandedDetails) "Sembunyikan" else "Lihat Detail",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.primary,
                        fontWeight = FontWeight.SemiBold
                    )
                    Icon(
                        imageVector = if (isExpandedDetails) Icons.Default.KeyboardArrowDown else Icons.Default.KeyboardArrowUp,
                        contentDescription = null,
                        tint = MaterialTheme.colorScheme.primary
                    )
                }
            }

            // Carousel Foto Produk & Detail Expandable
            AnimatedVisibility(visible = isExpandedDetails) {
                Column(modifier = Modifier.padding(top = 12.dp)) {
                    // Daftar Item Keranjang
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .heightIn(max = 200.dp)
                    ) {
                        uiState.cartItems.forEach { cartItem ->
                            CartItemRow(
                                cartItem = cartItem,
                                onIncreaseQuantity = { onIncreaseQty(cartItem.product.id) },
                                onDecreaseQuantity = { onDecreaseQty(cartItem.product.id) },
                                onEditBulkQty = { onEditBulkQty(cartItem.product) },
                                onRemove = { onRemoveItem(cartItem.product.id) }
                            )
                        }
                    }

                    Spacer(modifier = Modifier.height(8.dp))

                    // Input Diskon & Pajak
                    DiscountInputCard(
                        discountAmount = uiState.discount,
                        discountPercentage = uiState.discountPercentage,
                        onDiscountAmountChange = onDiscountChange,
                        onDiscountPercentageChange = onDiscountPercentageChange
                    )

                    Spacer(modifier = Modifier.height(6.dp))

                    TaxInputCard(
                        isTaxEnabled = uiState.isTaxEnabled,
                        taxPercentage = uiState.taxPercentage,
                        taxAmount = uiState.tax,
                        onTaxToggle = onTaxToggle,
                        onTaxPercentageChange = onTaxPercentageChange
                    )

                    Divider(modifier = Modifier.padding(vertical = 12.dp))
                }
            }

            // Preview Foto Produk (Horizontal Row) jika tidak di-expand
            if (!isExpandedDetails) {
                LazyRow(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(vertical = 8.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(uiState.cartItems, key = { it.product.id }) { item ->
                        Surface(
                            shape = RoundedCornerShape(8.dp),
                            color = MaterialTheme.colorScheme.surfaceVariant,
                            modifier = Modifier.size(44.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                // Placeholder produk (tanpa gambar dari backend)
                                Icon(
                                    imageVector = Icons.Default.Inventory2,
                                    contentDescription = item.product.name,
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.45f),
                                    modifier = Modifier.size(20.dp)
                                )
                                Surface(
                                    color = MaterialTheme.colorScheme.primary,
                                    shape = CircleShape,
                                    modifier = Modifier
                                        .align(Alignment.TopEnd)
                                        .size(18.dp)
                                ) {
                                    Text(
                                        text = item.getFormattedQuantity(),
                                        color = Color.White,
                                        style = MaterialTheme.typography.labelSmall,
                                        fontWeight = FontWeight.Bold,
                                        modifier = Modifier.wrapContentSize()
                                    )
                                }
                            }
                        }
                    }
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            // Baris Total Harga & Tombol Bayar
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Column {
                    Text(
                        text = "Total Pembayaran",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f)
                    )
                    Text(
                        text = uiState.getFormattedTotal(),
                        style = MaterialTheme.typography.titleLarge,
                        fontWeight = FontWeight.ExtraBold,
                        color = MaterialTheme.colorScheme.primary
                    )
                }

                Button(
                    onClick = onCheckoutClick,
                    modifier = Modifier
                        .height(48.dp)
                        .widthIn(min = 160.dp),
                    shape = RoundedCornerShape(12.dp)
                ) {
                    Text(
                        text = "Pilih Pembayaran",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold
                    )
                    Spacer(modifier = Modifier.width(6.dp))
                    Icon(
                        imageVector = Icons.Default.ArrowForward,
                        contentDescription = null,
                        modifier = Modifier.size(18.dp)
                    )
                }
            }
        }
    }
}

/**
 * Modal Bottom Sheet Opsi Metode Pembayaran (Direct Pay vs Midtrans Online)
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun PaymentMethodBottomSheet(
    uiState: TransactionUiState,
    onSelectDirectMethod: (String) -> Unit,
    onPaidAmountChange: (String) -> Unit,
    onSetExactAmount: () -> Unit,
    onProcessDirectPay: () -> Unit,
    onProcessOnlinePay: () -> Unit,
    onDismiss: () -> Unit
) {
    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 20.dp)
                .padding(bottom = 28.dp)
        ) {
            Text(
                text = "Pilih Metode Pembayaran",
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold
            )
            Text(
                text = "Total yang harus dibayar: ${uiState.getFormattedTotal()}",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
            )

            Spacer(modifier = Modifier.height(20.dp))

            // OPSI 1: PEMBAYARAN LANGSUNG (TUNAI / PIUTANG)
            Text(
                text = "1. Pembayaran Langsung Toko",
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary
            )

            Spacer(modifier = Modifier.height(8.dp))

            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterChip(
                    selected = uiState.directPaymentMethod == "cash",
                    onClick = { onSelectDirectMethod("cash") },
                    label = { Text("Tunai / Cash") },
                    leadingIcon = { Icon(Icons.Default.Money, contentDescription = null) }
                )

                FilterChip(
                    selected = uiState.directPaymentMethod == "receivable",
                    onClick = { onSelectDirectMethod("receivable") },
                    label = { Text("Piutang / Kasbon") },
                    leadingIcon = { Icon(Icons.Default.Receipt, contentDescription = null) }
                )
            }

            Spacer(modifier = Modifier.height(8.dp))

            PaidAmountSection(
                paidAmount = uiState.paidAmount,
                total = uiState.total,
                change = uiState.change,
                selectedMethod = when (uiState.directPaymentMethod) {
                    "receivable" -> PaymentMethodEnum.CREDIT
                    else -> PaymentMethodEnum.CASH
                },
                onPaidAmountChange = onPaidAmountChange,
                onSetExactAmount = onSetExactAmount
            )

            Spacer(modifier = Modifier.height(12.dp))

            Button(
                onClick = onProcessDirectPay,
                modifier = Modifier
                    .fillMaxWidth()
                    .height(48.dp),
                enabled = uiState.canSubmitTransaction() && !uiState.isLoading,
                shape = RoundedCornerShape(10.dp)
            ) {
                if (uiState.isProcessing) {
                    CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White)
                } else {
                    Icon(Icons.Default.CheckCircle, contentDescription = null)
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("Konfirmasi Bayar (${if (uiState.directPaymentMethod == "receivable") "Piutang" else "Tunai"})")
                }
            }

            Spacer(modifier = Modifier.height(20.dp))
            Divider()
            Spacer(modifier = Modifier.height(16.dp))

            // OPSI 2: TRANSFER ONLINE / QRIS (MIDTRANS)
            Text(
                text = "2. Pembayaran Online / Digital",
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.secondary
            )

            Spacer(modifier = Modifier.height(8.dp))

            OutlinedButton(
                onClick = onProcessOnlinePay,
                modifier = Modifier
                    .fillMaxWidth()
                    .height(48.dp),
                enabled = !uiState.isLoading,
                shape = RoundedCornerShape(10.dp),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.secondary)
            ) {
                if (uiState.isLoading) {
                    CircularProgressIndicator(modifier = Modifier.size(20.dp), color = MaterialTheme.colorScheme.secondary)
                } else {
                    Icon(Icons.Default.QrCode2, contentDescription = null, tint = MaterialTheme.colorScheme.secondary)
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(
                        text = "Bayar via QRIS / Bank Transfer (Midtrans)",
                        color = MaterialTheme.colorScheme.secondary,
                        fontWeight = FontWeight.Bold
                    )
                }
            }
        }
    }
}

// Sub-komponen pendukung bawaan
@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun TransactionTopBar(
    storeName: String,
    onHistoryClick: () -> Unit,
    onFilterClick: () -> Unit,
    hasActiveFilter: Boolean
) {
    TopAppBar(
        title = {
            Column {
                Text(text = "Transaksi", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text(text = storeName, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f))
            }
        },
        actions = {
            IconButton(onClick = onHistoryClick) { Icon(Icons.Default.History, contentDescription = "Riwayat") }
            // Ikon filter: buka panel filter kategori, satuan, dan urutan produk
            Box {
                IconButton(onClick = onFilterClick) {
                    Icon(
                        imageVector = Icons.Default.FilterList,
                        contentDescription = "Filter Produk",
                        tint = if (hasActiveFilter) MaterialTheme.colorScheme.primary
                        else MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                if (hasActiveFilter) {
                    Box(
                        modifier = Modifier
                            .align(Alignment.TopEnd)
                            .offset(x = (-8).dp, y = 6.dp)
                            .size(8.dp)
                            .background(MaterialTheme.colorScheme.primary, CircleShape)
                    )
                }
            }
        },
        colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface)
    )
}

@Composable
private fun SearchSection(searchQuery: String, onSearchChange: (String) -> Unit, isSearching: Boolean) {
    val focusRequester = remember { FocusRequester() }
    val keyboardController = LocalSoftwareKeyboardController.current

    Surface(modifier = Modifier.fillMaxWidth(), color = MaterialTheme.colorScheme.surface, shadowElevation = 2.dp) {
        Column(modifier = Modifier.padding(16.dp)) {
            OutlinedTextField(
                value = searchQuery,
                onValueChange = onSearchChange,
                modifier = Modifier
                    .fillMaxWidth()
                    .focusRequester(focusRequester),
                placeholder = { Text("Cari produk kasir...") },
                leadingIcon = { Icon(Icons.Default.Search, contentDescription = "Cari") },
                trailingIcon = {
                    if (searchQuery.isNotEmpty()) {
                        IconButton(onClick = { onSearchChange("") }) { Icon(Icons.Default.Clear, contentDescription = "Hapus") }
                    } else {
                        IconButton(onClick = { }) { Icon(Icons.Default.QrCodeScanner, contentDescription = "Scan") }
                    }
                },
                keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                keyboardActions = KeyboardActions(onSearch = { keyboardController?.hide() }),
                singleLine = true,
                shape = RoundedCornerShape(12.dp)
            )

            AnimatedVisibility(visible = isSearching) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 8.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp)
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(text = "Mencari...", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
                }
            }
        }
    }
}

@Composable
private fun QuickActionsRow(
    isBestSellerMode: Boolean,
    onFavoriteClick: () -> Unit,
    onBundleClick: () -> Unit
) {
    LazyRow(
        modifier = Modifier.fillMaxWidth(),
        contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            FilterChip(
                selected = isBestSellerMode,
                onClick = onFavoriteClick,
                label = { Text("Favorit") },
                leadingIcon = { Icon(Icons.Default.Star, contentDescription = null, modifier = Modifier.size(18.dp)) }
            )
        }
        item {
            FilterChip(
                selected = false,
                onClick = onBundleClick,
                label = { Text("Paket") },
                leadingIcon = { Icon(Icons.Default.LocalOffer, contentDescription = null, modifier = Modifier.size(18.dp)) }
            )
        }
    }
}

@Composable
private fun PaidAmountSection(
    paidAmount: String,
    total: Double,
    change: Double,
    selectedMethod: PaymentMethodEnum,
    onPaidAmountChange: (String) -> Unit,
    onSetExactAmount: () -> Unit
) {
    Column {
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            OutlinedTextField(
                value = paidAmount,
                onValueChange = onPaidAmountChange,
                modifier = Modifier.weight(1f),
                label = { Text("Jumlah Uang Diterima") },
                leadingIcon = { Text("Rp") },
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number, imeAction = ImeAction.Done),
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                enabled = selectedMethod == PaymentMethodEnum.CASH
            )

            if (selectedMethod == PaymentMethodEnum.CASH) {
                OutlinedButton(
                    onClick = onSetExactAmount,
                    modifier = Modifier.align(Alignment.CenterVertically)
                ) {
                    Text("Uang Pas")
                }
            }
        }

        if (change > 0 && selectedMethod == PaymentMethodEnum.CASH) {
            Spacer(modifier = Modifier.height(8.dp))
            Surface(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(8.dp),
                color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.35f)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Text(text = "Kembalian", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.Medium)
                    Text(
                        text = "Rp ${"%,d".format(change.toLong()).replace(',', '.')}",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold,
                        color = MaterialTheme.colorScheme.primary
                    )
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun BulkQuantityDialog(
    product: Product,
    initialQuantity: Double,
    onConfirm: (Double) -> Unit,
    onDismiss: () -> Unit
) {
    var qtyInput by remember {
        mutableStateOf(
            if (initialQuantity > 0.0) {
                if (initialQuantity % 1.0 == 0.0) initialQuantity.toInt().toString()
                else initialQuantity.toBigDecimal().stripTrailingZeros().toPlainString()
            } else ""
        )
    }

    val unitLower = product.unitSymbol.lowercase()
    val presets = when (unitLower) {
        "kg", "l", "liter" -> listOf(0.25, 0.5, 1.0, 1.5, 2.0, 3.0, 5.0)
        "g", "gram", "ml" -> listOf(100.0, 250.0, 500.0, 750.0, 1000.0)
        else -> listOf(0.5, 1.0, 2.0, 3.0)
    }

    val parsedQty = qtyInput.replace(',', '.').toDoubleOrNull() ?: 0.0
    val estimatedSubtotal = parsedQty * product.price

    AlertDialog(
        onDismissRequest = onDismiss,
        title = {
            Column {
                Text(text = product.name, fontWeight = FontWeight.Bold)
                Text(
                    text = "Harga: ${product.formattedPriceWithUnit}",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.primary
                )
            }
        },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Text(
                    text = "Pilih Takaran Cepat (${product.unitSymbol}):",
                    style = MaterialTheme.typography.labelMedium
                )

                FlowRow(
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    presets.forEach { preset ->
                        val label = if (preset % 1.0 == 0.0) "${preset.toInt()} ${product.unitSymbol}"
                        else "$preset ${product.unitSymbol}"

                        FilterChip(
                            selected = parsedQty == preset,
                            onClick = {
                                qtyInput = if (preset % 1.0 == 0.0) preset.toInt().toString()
                                else preset.toString()
                            },
                            label = { Text(label) }
                        )
                    }
                }

                OutlinedTextField(
                    value = qtyInput,
                    onValueChange = { qtyInput = it },
                    label = { Text("Input Manual (${product.unitSymbol})") },
                    placeholder = { Text("Contoh: 1.5") },
                    suffix = { Text(product.unitSymbol) },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                if (parsedQty > 0.0) {
                    Text(
                        text = "Subtotal: Rp ${"%,d".format(estimatedSubtotal.toLong()).replace(',', '.')}",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold,
                        color = MaterialTheme.colorScheme.primary
                    )
                }
            }
        },
        confirmButton = {
            Button(
                onClick = { onConfirm(parsedQty) },
                enabled = parsedQty > 0.0
            ) {
                Text("Simpan ke Keranjang")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Batal")
            }
        }
    )
}