package com.umar.warunggo.ui.components.lists

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.umar.warunggo.data.api.BackendRecentTransactionDto
import com.umar.warunggo.data.api.parseBackendDate
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Kartu riwayat transaksi (dipakai bersama oleh halaman Riwayat Transaksi
 * dan bagian "Transaksi Terakhir" pada halaman Dashboard).
 *
 * Menampilkan: kode invoice, metode pembayaran, tanggal & jam, nama kasir,
 * total, serta tombol untuk membuka detail struk.
 *
 * @param transaction data transaksi dari backend.
 * @param onClick dipanggil saat kartu / tombol "Detail Struk" ditekan.
 * @param onSettle dipanggil saat tombol "Lunasi" (piutang) ditekan.
 * @param isSettling true saat proses pelunasan piutang sedang berjalan.
 */
@Composable
fun TransactionHistoryItemCard(
    transaction: BackendRecentTransactionDto,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    onSettle: (() -> Unit)? = null,
    isSettling: Boolean = false
) {
    val methodLabel = transaction.paymentMethod?.methodName
        ?: transaction.paymentMethod?.name
        ?: transaction.paymentMethod?.displayName
        ?: "Tunai"

    // Piutang / kasbon yang belum dibayar -> tampilkan tombol pelunasan.
    val isReceivable = listOf("piutang", "kasbon", "hutang", "kredit")
        .any { methodLabel.lowercase().contains(it) }
    val isUnpaid = transaction.paymentStatus?.lowercase() == "pending"
    val canSettle = onSettle != null && isReceivable && isUnpaid
    val formattedDate = remember(transaction.transactionDate) {
        val millis = parseBackendDate(transaction.transactionDate)
        val outputFormat = SimpleDateFormat("dd MMM yyyy, HH:mm", Locale("id", "ID"))
        outputFormat.format(Date(millis))
    }

    val priceFormatted = remember(transaction.totalPrice) {
        val total = transaction.totalPrice
        "Rp ${"%,d".format(total.toLong()).replace(',', '.')}"
    }

    Card(
        modifier = modifier
            .fillMaxWidth()
            .clickable(onClick = onClick),
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp)
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = transaction.invoiceCode ?: "INV-${transaction.id}",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.primary
                )
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Surface(
                        shape = RoundedCornerShape(6.dp),
                        color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.5f)
                    ) {
                        Text(
                            text = methodLabel,
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                            fontWeight = FontWeight.SemiBold
                        )
                    }

                    if (isReceivable) {
                        Surface(
                            shape = RoundedCornerShape(6.dp),
                            color = if (isUnpaid) {
                                MaterialTheme.colorScheme.errorContainer.copy(alpha = 0.6f)
                            } else {
                                MaterialTheme.colorScheme.secondaryContainer.copy(alpha = 0.6f)
                            }
                        ) {
                            Text(
                                text = if (isUnpaid) "Belum Lunas" else "Lunas",
                                style = MaterialTheme.typography.labelSmall,
                                color = if (isUnpaid) {
                                    MaterialTheme.colorScheme.error
                                } else {
                                    MaterialTheme.colorScheme.onSecondaryContainer
                                },
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                                fontWeight = FontWeight.SemiBold
                            )
                        }
                    }
                    IconButton(
                        onClick = onClick,
                        modifier = Modifier.size(28.dp)
                    ) {
                        Icon(
                            imageVector = Icons.Default.Receipt,
                            contentDescription = "Detail Struk",
                            tint = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.size(18.dp)
                        )
                    }
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Column {
                    Text(
                        text = formattedDate,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.6f)
                    )
                    if (!transaction.user?.name.isNullOrBlank()) {
                        Spacer(modifier = Modifier.height(2.dp))
                        Text(
                            text = "Kasir: ${transaction.user?.name}",
                            style = MaterialTheme.typography.bodySmall,
                            fontWeight = FontWeight.Medium
                        )
                    }
                }
                Text(
                    text = priceFormatted,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurface
                )
            }

            if (canSettle) {
                Spacer(modifier = Modifier.height(4.dp))

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.End,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    TextButton(
                        onClick = onSettle ?: {},
                        enabled = !isSettling
                    ) {
                        if (isSettling) {
                            CircularProgressIndicator(
                                modifier = Modifier.size(14.dp),
                                strokeWidth = 2.dp
                            )
                            Spacer(modifier = Modifier.width(6.dp))
                        }
                        Text("Lunasi Piutang")
                    }
                }
            }
        }
    }
}
