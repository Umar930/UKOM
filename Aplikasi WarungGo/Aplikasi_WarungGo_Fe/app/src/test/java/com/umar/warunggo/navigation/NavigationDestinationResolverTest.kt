package com.umar.warunggo.navigation

import com.umar.warunggo.data.model.UserRole
import org.junit.Assert.assertEquals
import org.junit.Test

class NavigationDestinationResolverTest {

    @Test
    fun ownerShouldGoToDashboard() {
        assertEquals(Screen.Dashboard.route, resolvePostLoginDestination(UserRole.OWNER))
    }

    @Test
    fun kasirShouldGoToTransactionScreen() {
        assertEquals(Screen.TransactionList.route, resolvePostLoginDestination(UserRole.KASIR))
    }

    @Test
    fun unknownRoleShouldFallbackToDashboard() {
        assertEquals(Screen.Dashboard.route, resolvePostLoginDestination(null))
    }
}
