package com.umar.warunggo.ui.components

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.foundation.layout.Row
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.umar.warunggo.data.model.StockStatus
import com.umar.warunggo.ui.product.SortOption

/**
 * Bottom sheet filter produk.
 *
 * Kategori memakai daftar kategori dari backend (bukan enum lokal) supaya
 * kategori yang tampil selalu sama dengan data di server. Semua chip memakai
 * FlowRow sehingga tetap rapi dan responsif di layar sempit.
 */
@OptIn(ExperimentalLayoutApi::class, ExperimentalMaterial3Api::class)
@Composable
fun FilterBottomSheet(
    categories: List<String>,
    selectedCategory: String?,
    selectedStockStatus: StockStatus?,
    selectedSortOption: SortOption,
    onCategorySelected: (String?) -> Unit,
    onStockStatusSelected: (StockStatus?) -> Unit,
    onSortOptionSelected: (SortOption) -> Unit,
    onDismiss: () -> Unit,
    onApply: () -> Unit
) {
    ModalBottomSheet(
        onDismissRequest = onDismiss,
        containerColor = MaterialTheme.colorScheme.surface
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .verticalScroll(rememberScrollState())
        ) {
            Text(
                text = "Filter & Urutkan",
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold,
                modifier = Modifier.padding(bottom = 16.dp)
            )

            // ================= Kategori (dari backend) =================
            SectionTitle("Kategori")

            if (categories.isEmpty()) {
                Text(
                    text = "Belum ada kategori dari server",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            } else {
                FlowRow(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    ChipItem(
                        label = "Semua",
                        selected = selectedCategory == null,
                        onClick = { onCategorySelected(null) }
                    )

                    categories.forEach { category ->
                        ChipItem(
                            label = category,
                            selected = selectedCategory.equals(category, ignoreCase = true),
                            onClick = { onCategorySelected(category) }
                        )
                    }
                }
            }

            Spacer(modifier = Modifier.height(20.dp))

            // ================= Status stok =================
            SectionTitle("Status Stok")

            FlowRow(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                val options = listOf(
                    null to "Semua",
                    StockStatus.AVAILABLE to "Tersedia",
                    StockStatus.LOW_STOCK to "Stok Menipis",
                    StockStatus.OUT_OF_STOCK to "Habis"
                )

                options.forEach { (status, label) ->
                    ChipItem(
                        label = label,
                        selected = selectedStockStatus == status,
                        onClick = { onStockStatusSelected(status) }
                    )
                }
            }

            Spacer(modifier = Modifier.height(20.dp))

            // ================= Urutkan =================
            SectionTitle("Urutkan")

            FlowRow(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                SortOption.entries.forEach { option ->
                    ChipItem(
                        label = option.displayName,
                        selected = selectedSortOption == option,
                        onClick = { onSortOptionSelected(option) }
                    )
                }
            }

            Spacer(modifier = Modifier.height(24.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedButton(
                    onClick = {
                        onCategorySelected(null)
                        onStockStatusSelected(null)
                        onSortOptionSelected(SortOption.NAME_ASC)
                    },
                    modifier = Modifier.weight(1f)
                ) { Text("Reset") }

                Button(
                    onClick = {
                        onApply()
                        onDismiss()
                    },
                    modifier = Modifier.weight(1f)
                ) { Text("Terapkan") }
            }

            Spacer(modifier = Modifier.height(24.dp))
        }
    }
}

@Composable
private fun SectionTitle(text: String) {
    Text(
        text = text,
        style = MaterialTheme.typography.titleSmall,
        fontWeight = FontWeight.SemiBold,
        modifier = Modifier.padding(bottom = 10.dp)
    )
}

@Composable
private fun ChipItem(
    label: String,
    selected: Boolean,
    onClick: () -> Unit
) {
    FilterChip(
        selected = selected,
        onClick = onClick,
        label = { Text(label) }
    )
}
