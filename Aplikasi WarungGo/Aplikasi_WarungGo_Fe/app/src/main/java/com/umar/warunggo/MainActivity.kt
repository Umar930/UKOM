package com.umar.warunggo

import android.os.Bundle
import android.util.Log
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.navigation.compose.rememberNavController
import androidx.compose.runtime.getValue
import androidx.compose.runtime.collectAsState
import com.umar.warunggo.navigation.NavGraph
import com.umar.warunggo.ui.theme.ThemePreferencesManager
import com.umar.warunggo.ui.theme.WarungGoTheme
import androidx.activity.viewModels
import com.umar.warunggo.ui.transaction.TransactionViewModel
import android.content.Intent
/**
 * MainActivity
 * Entry point aplikasi WarungGo dengan login/register flow
 */
class MainActivity : ComponentActivity() {
    private val transactionViewModel: TransactionViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        handleDeepLink(intent)
        
        try {
            ThemePreferencesManager.initialize(applicationContext)
            enableEdgeToEdge()
            setContent {

                val themePreferences by ThemePreferencesManager.settings.collectAsState()
                WarungGoTheme(
                    themeMode = themePreferences.themeMode,
                    accentPalette = themePreferences.accentPalette
                ) {
                    val navController = rememberNavController()
                    NavGraph(
                        navController = navController
                    )
                }
            }
        } catch (e: Exception) {
            Log.e("MainActivity", "Error during onCreate", e)
            throw e
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        handleDeepLink(intent)
    }

    private fun handleDeepLink(intent: Intent?) {
        val data = intent?.data
        if (data != null && data.scheme == "warunggo" && data.host == "payment-finish") {
            // Ambil channel name jika dikirim lewat query parameter
            val paymentType = data.getQueryParameter("payment_type")
                ?: data.getQueryParameter("payment_method")
                ?: "Online Payment"

            // Panggil ViewModel untuk langsung menampilkan Struk
            transactionViewModel.confirmOnlinePaymentFinished(
                rawChannelOrType = paymentType.replace("_", " ").uppercase()
            )
        }
    }
}