package com.umar.warunggo.data.api

import org.junit.Assert.assertEquals
import org.junit.Test

/**
 * Pastikan metode pembayaran tunai & piutang dipetakan ke id yang benar dari
 * backend (bukan fallback id legacy yang bisa salah, mis. BCA VA).
 */
class PaymentMethodResolverTest {

    private val paymentMethods = listOf(
        PaymentMethodDto(id = 1, name = "QRIS", code = "qris"),
        PaymentMethodDto(id = 4, name = "BCA Virtual Account", code = "bca_va"),
        PaymentMethodDto(id = 23, name = "Cash", code = "cash"),
        PaymentMethodDto(id = 24, name = "Piutang / Kasbon", code = "receivable"),
    )

    @Test
    fun cashMapsToCashMethod() {
        assertEquals(23, resolvePaymentMethodId("cash", paymentMethods))
    }

    @Test
    fun receivableMapsToReceivableMethod() {
        assertEquals(24, resolvePaymentMethodId("receivable", paymentMethods))
    }

    @Test
    fun qrisMapsToQrisMethod() {
        assertEquals(1, resolvePaymentMethodId("qris", paymentMethods))
    }

    @Test
    fun fallbackByNameWhenCodeMissing() {
        val methods = listOf(
            PaymentMethodDto(id = 7, name = "Piutang Warung"),
            PaymentMethodDto(id = 8, name = "Tunai"),
        )

        assertEquals(7, resolvePaymentMethodId("receivable", methods))
        assertEquals(8, resolvePaymentMethodId("cash", methods))
    }

    @Test
    fun legacyFallbackWhenListEmpty() {
        assertEquals(1, resolvePaymentMethodId("cash", emptyList()))
        assertEquals(4, resolvePaymentMethodId("receivable", emptyList()))
    }
}
