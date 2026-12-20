package com.umar.warunggo.utils

import com.umar.warunggo.data.model.StoreInfo
import com.umar.warunggo.data.session.SessionManager

/**
 * Menentukan nama warung yang ditampilkan pada header struk pembayaran.
 *
 * Urutan prioritas:
 * 1. data warung pada transaksi (paling akurat — warung yang melakukan transaksi),
 * 2. data warung pada session user yang sedang login,
 * 3. fallback umum.
 */
object StoreNameResolver {

    const val FALLBACK_NAME = "WarungGo"

    fun resolve(transactionStore: StoreInfo? = null): String {
        return transactionStore.storeDisplayName()
            ?: SessionManager.getUser()?.storeInfo.storeDisplayName()
            ?: SessionManager.getUser()?.storeName?.takeIf { it.isNotBlank() }
            ?: FALLBACK_NAME
    }

    private fun StoreInfo?.storeDisplayName(): String? {
        if (this == null) return null

        val label = storeName?.takeIf { it.isNotBlank() } ?: name.takeIf { it.isNotBlank() }

        return label
    }
}
