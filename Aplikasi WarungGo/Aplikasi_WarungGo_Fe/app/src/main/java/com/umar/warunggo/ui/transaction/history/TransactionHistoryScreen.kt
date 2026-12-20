package com.umar.warunggo.ui.transaction.history

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.data.api.BackendRecentTransactionDto
import com.umar.warunggo.ui.components.ReceiptDialog
import com.umar.warunggo.ui.components.header.PageHeader
import com.umar.warunggo.ui.components.lists.TransactionHistoryItemCard

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TransactionHistoryScreen(
    viewModel: TransactionHistoryViewModel = viewModel(),
    onNavigateBack: () -> Unit = {},
    onNavigateToDetail: (String) -> Unit = {},
    onNotificationClick: () -> Unit = {},
    onProfileClick: () -> Unit = {}
) {
    val uiState by viewModel.uiState.collectAsState()
    var showFilterSheet by remember { mutableStateOf(false) }
    var settleTarget by remember { mutableStateOf<BackendRecentTransactionDto?>(null) }
    val snackbarHostState = remember { SnackbarHostState() }

    LaunchedEffect(uiState.successMessage) {
        uiState.successMessage?.let {
            snackbarHostState.showSnackbar(it)
            viewModel.consumeSuccessMessage()
        }
    }

    if (settleTarget != null) {
        AlertDialog(
            onDismissRequest = { settleTarget = null },
            title = { Text("Lunasi Piutang") },
            text = {
                Text(
                    "Tandai transaksi ${settleTarget?.invoiceCode.orEmpty()} sebagai sudah dibayar? " +
                        "Status transaksi akan berubah menjadi lunas."
                )
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        settleTarget?.id?.let { viewModel.settleTransaction(it) }
                        settleTarget = null
                    }
                ) { Text("Lunasi") }
            },
            dismissButton = {
                TextButton(onClick = { settleTarget = null }) { Text("Batal") }
            }
        )
    }

    Box(modifier = Modifier.fillMaxSize()) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .statusBarsPadding()
    ) {
        PageHeader(
            pageName = "Riwayat Transaksi",
            titleOverride = "Riwayat Transaksi",
            showActions = true,
            onBackClick = onNavigateBack,
            onActionClick = { showFilterSheet = true },
            onNotificationClick = onNotificationClick,
            onProfileClick = onProfileClick
        )

        Box(modifier = Modifier.fillMaxSize()) {
            when {
                uiState.isLoading || uiState.isDetailLoading -> {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator()
                    }
                }
                uiState.errorMessage != null -> {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Text(text = uiState.errorMessage!!, color = MaterialTheme.colorScheme.error)
                            Spacer(modifier = Modifier.height(8.dp))
                            Button(onClick = { viewModel.loadTransactions() }) {
                                Text("Coba Lagi")
                            }
                        }
                    }
                }
                uiState.transactions.isEmpty() -> {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Text(
                            text = "Belum ada riwayat transaksi",
                            style = MaterialTheme.typography.bodyLarge,
                            color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
                        )
                    }
                }
                else -> {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        items(uiState.transactions) { trx ->
                            TransactionHistoryItemCard(
                                transaction = trx,
                                onClick = { trx.id?.let { viewModel.loadTransactionDetail(it.toString()) } },
                                onSettle = { settleTarget = trx },
                                isSettling = uiState.settlingTransactionId != null &&
                                    uiState.settlingTransactionId == trx.id
                            )
                        }
                    }
                }
            }
        }
    }

    SnackbarHost(
        hostState = snackbarHostState,
        modifier = Modifier.align(Alignment.BottomCenter)
    )
    }

    if (uiState.showReceipt && uiState.selectedTransaction != null) {
        val trx = uiState.selectedTransaction!!
        val receiptTransaction = trx.toReceiptTransaction()

        ReceiptDialog(
            transaction = receiptTransaction,
            storeName = com.umar.warunggo.utils.StoreNameResolver.resolve(trx.store),
            onDismiss = { viewModel.hideReceipt() },
            onPrint = {},
            onShare = {},
            onNewTransaction = { viewModel.hideReceipt() }
        )
    }

    if (showFilterSheet) {
        ModalBottomSheet(onDismissRequest = { showFilterSheet = false }) {
            Column(modifier = Modifier.padding(16.dp)) {
                Text("Filter Periode", style = MaterialTheme.typography.titleLarge)
                Spacer(modifier = Modifier.height(16.dp))
                Button(onClick = { viewModel.loadTransactions("today"); showFilterSheet = false }, modifier = Modifier.fillMaxWidth()) { Text("Hari Ini") }
                Spacer(modifier = Modifier.height(8.dp))
                Button(onClick = { viewModel.loadTransactions("weekly"); showFilterSheet = false }, modifier = Modifier.fillMaxWidth()) { Text("Mingguan") }
                Spacer(modifier = Modifier.height(8.dp))
                Button(onClick = { viewModel.loadTransactions("monthly"); showFilterSheet = false }, modifier = Modifier.fillMaxWidth()) { Text("Bulanan") }
                Spacer(modifier = Modifier.height(16.dp))
            }
        }
    }
}
