package com.umar.warunggo.ui.product

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.tooling.preview.Preview
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.ui.theme.*

/**
 * Product Detail Screen - Displays full product information
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductDetailScreen(
    productId: String,
    onBackClick: () -> Unit,
    onEditClick: (String) -> Unit,
    modifier: Modifier = Modifier
) {
    // Sample product data (in real app, fetch from ViewModel)
    val product = remember { getSampleProduct(productId) }
    
    Scaffold(
        topBar = {
            TopAppBar(
                title = { 
                    Text(
                        text = "Detail Produk",
                        fontWeight = FontWeight.Bold
                    )
                },
                navigationIcon = {
                    IconButton(onClick = onBackClick) {
                        Icon(
                            imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                            contentDescription = "Kembali"
                        )
                    }
                },
                actions = {
                    IconButton(onClick = { onEditClick(productId) }) {
                        Icon(
                            imageVector = Icons.Filled.Edit,
                            contentDescription = "Edit Produk",
                            tint = PrimaryGreen
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = BackgroundDark,
                    titleContentColor = TextPrimary
                )
            )
        },
        containerColor = BackgroundDark
    ) { padding ->
        Column(
            modifier = modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            // Product Image Placeholder
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(200.dp)
                    .clip(RoundedCornerShape(16.dp))
                    .background(CardDark),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = Icons.Filled.Inventory2,
                    contentDescription = null,
                    tint = TextSecondary,
                    modifier = Modifier.size(80.dp)
                )
            }
            
            // Product Name and Category
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = CardDark)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(16.dp)
                ) {
                    Text(
                        text = product.name,
                        fontSize = 22.sp,
                        fontWeight = FontWeight.Bold,
                        color = TextPrimary
                    )
                    
                    Spacer(modifier = Modifier.height(8.dp))
                    
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        Box(
                            modifier = Modifier
                                .clip(RoundedCornerShape(8.dp))
                                .background(PrimaryGreen.copy(alpha = 0.15f))
                                .padding(horizontal = 12.dp, vertical = 6.dp)
                        ) {
                            Text(
                                text = product.category.displayName,
                                fontSize = 13.sp,
                                color = PrimaryGreen,
                                fontWeight = FontWeight.Medium
                            )
                        }
                        
                        if (product.barcode != null) {
                            Box(
                                modifier = Modifier
                                    .clip(RoundedCornerShape(8.dp))
                                    .background(InfoBlue.copy(alpha = 0.15f))
                                    .padding(horizontal = 12.dp, vertical = 6.dp)
                            ) {
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(4.dp)
                                ) {
                                    Icon(
                                        imageVector = Icons.Filled.QrCode,
                                        contentDescription = null,
                                        tint = InfoBlue,
                                        modifier = Modifier.size(14.dp)
                                    )
                                    Text(
                                        text = product.barcode!!,
                                        fontSize = 12.sp,
                                        color = InfoBlue
                                    )
                                }
                            }
                        }
                    }
                }
            }
            
            // Pricing Section
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = CardDark)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Text(
                        text = "Harga",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.Bold,
                        color = TextPrimary
                    )
                    
                    HorizontalDivider(color = DividerDark)
                    
                    DetailRow(
                        label = "Harga Jual",
                        value = formatCurrency(product.price),
                        valueColor = SuccessGreen
                    )
                    
                    DetailRow(
                        label = "Harga Modal",
                        value = formatCurrency(product.costPrice)
                    )
                    
                    DetailRow(
                        label = "Keuntungan per Item",
                        value = formatCurrency(product.profitMargin.toLong()),
                        valueColor = PrimaryGreen
                    )
                    
                    DetailRow(
                        label = "Margin Keuntungan",
                        value = "${String.format("%.1f", product.profitPercentage)}%",
                        valueColor = PrimaryGreen
                    )
                }
            }
            
            // Stock Section  
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = CardDark)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Text(
                        text = "Stok",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.Bold,
                        color = TextPrimary
                    )
                    
                    HorizontalDivider(color = DividerDark)
                    
                    DetailRow(
                        label = "Stok Saat Ini",
                        value = "${product.stock} pcs",
                        valueColor = getStockColor(product.stock, product.minStock)
                    )
                    
                    DetailRow(
                        label = "Stok Minimum",
                        value = "${product.minStock} pcs"
                    )
                    
                    // Stock Status Indicator
                    val stockStatus = when {
                        product.stock <= product.minStock -> "Stok Menipis"
                        product.stock <= product.minStock * 2 -> "Stok Sedang"
                        else -> "Stok Aman"
                    }
                    val stockStatusColor = getStockColor(product.stock, product.minStock)
                    
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(8.dp))
                            .background(stockStatusColor.copy(alpha = 0.15f))
                            .padding(12.dp)
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Icon(
                                imageVector = when {
                                    product.stock <= product.minStock -> Icons.Filled.Warning
                                    product.stock <= product.minStock * 2 -> Icons.Filled.Info
                                    else -> Icons.Filled.CheckCircle
                                },
                                contentDescription = null,
                                tint = stockStatusColor,
                                modifier = Modifier.size(20.dp)
                            )
                            Text(
                                text = stockStatus,
                                fontSize = 14.sp,
                                fontWeight = FontWeight.Medium,
                                color = stockStatusColor
                            )
                        }
                    }
                }
            }
            
            // Stock Value
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = PrimaryGreen.copy(alpha = 0.15f))
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(16.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column {
                        Text(
                            text = "Nilai Stok (Modal)",
                            fontSize = 14.sp,
                            color = TextSecondary
                        )
                        Text(
                            text = formatCurrency(product.costPrice * product.stock),
                            fontSize = 20.sp,
                            fontWeight = FontWeight.Bold,
                            color = PrimaryGreen
                        )
                    }
                    
                    Icon(
                        imageVector = Icons.Filled.Inventory,
                        contentDescription = null,
                        tint = PrimaryGreen,
                        modifier = Modifier.size(32.dp)
                    )
                }
            }
            
            Spacer(modifier = Modifier.height(80.dp)) // Bottom nav space
        }
    }
}

@Composable
private fun DetailRow(
    label: String,
    value: String,
    valueColor: Color = TextPrimary
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(
            text = label,
            fontSize = 14.sp,
            color = TextSecondary
        )
        Text(
            text = value,
            fontSize = 14.sp,
            fontWeight = FontWeight.SemiBold,
            color = valueColor
        )
    }
}

private fun getStockColor(currentStock: Double, minStock: Double): Color {
    return when {
        currentStock <= minStock -> DangerRed
        currentStock <= minStock * 2 -> WarningYellow
        else -> SuccessGreen
    }
}

private fun formatCurrency(amount: Double): String {
    return "Rp ${String.format("%,.0f", amount).replace(',', '.')}"
}

private fun formatCurrency(amount: Long): String {
    return "Rp ${String.format("%,d", amount).replace(',', '.')}"
}

private fun getSampleProduct(productId: String): Product {
    return Product(
        id = productId,
        name = "Indomie Goreng Original",
        category = ProductCategory.MAKANAN,
        price = 3500.0,
        costPrice = 2800.0,
        stock = 25.0,
        minStock = 10.0,
        barcode = "8992388115419"
    )
}

@Preview(showBackground = true, backgroundColor = 0xFF121212)
@Composable
private fun ProductDetailScreenPreview() {
    WarungGoTheme {
        ProductDetailScreen(
            productId = "sample-id",
            onBackClick = {},
            onEditClick = {}
        )
    }
}
