package com.umar.warunggo.ui.transaction.history

import com.umar.warunggo.data.api.BackendRecentTransactionDto
import com.umar.warunggo.data.api.PaymentMethodResponse
import com.umar.warunggo.data.api.parseBackendDate
import com.umar.warunggo.data.model.CartItem
import com.umar.warunggo.data.model.Product
import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.Transaction

/**
 * Konversi BackendRecentTransactionDto ke model Transaction agar bisa
 * ditampilkan pada ReceiptDialog (dipakai halaman Riwayat Transaksi
 * dan Dashboard).
 */
fun BackendRecentTransactionDto.toReceiptTransaction(): Transaction {
    val millis = parseBackendDate(transactionDate)

    // Konversi detail transaksi (barang yang dibeli) ke CartItem
    val cartItems = details.map { detail ->
        val product = Product(
            id = detail.productId?.toString() ?: id?.toString() ?: "",
            name = detail.productName ?: detail.product?.name ?: "Produk",
            price = detail.price,
            stock = 0.0,
            category = ProductCategory.LAINNYA,
            // Satuan produk mengikuti data backend agar struk menampilkan
            // satuan yang benar (kg, liter, pcs, ...).
            unit = detail.product?.unit
        )
        CartItem(
            product = product,
            quantity = detail.qty
        )
    }

    return Transaction(
        id = invoiceCode ?: id?.toString() ?: "",
        transactionDate = millis,
        items = cartItems,
        subtotal = totalPrice,
        discount = 0.0,
        tax = 0.0,
        total = totalPrice,
        paymentMethodEnum = paymentMethod?.let {
            PaymentMethodResponse(
                id = it.id,
                name = it.name,
                displayName = it.displayName,
                methodName = it.methodName
            )
        },
        paymentChannelName = paymentMethod?.methodName
            ?: paymentMethod?.name
            ?: paymentMethod?.displayName
            ?: "Tunai",
        paidAmount = totalPrice,
        change = 0.0,
        customerName = user?.name,
        notes = null
    )
}
