package com.umar.warunggo.navigation

import androidx.compose.animation.*
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.unit.dp
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.*
import androidx.navigation.navArgument
import com.umar.warunggo.data.session.SessionManager
import com.umar.warunggo.ui.auth.login.LoginScreen
import com.umar.warunggo.ui.auth.register.RegisterScreen
import com.umar.warunggo.ui.dashboard.DashboardScreen
import com.umar.warunggo.ui.notification.NotificationScreen
import com.umar.warunggo.ui.notification.NotificationViewModel
import com.umar.warunggo.ui.product.AddEditProductScreen
import com.umar.warunggo.ui.product.ProductDetailScreen
import com.umar.warunggo.ui.product.ProductListScreen
import com.umar.warunggo.ui.profile.ProfileScreen
import com.umar.warunggo.ui.profile.StoreSettingsScreen
import com.umar.warunggo.ui.staff.StaffManagementScreen
import com.umar.warunggo.ui.report.ReportScreen
import com.umar.warunggo.ui.splash.SplashScreen
import com.umar.warunggo.ui.transaction.history.TransactionHistoryScreen
import com.umar.warunggo.ui.transaction.TransactionScreen
import com.umar.warunggo.ui.theme.*
import androidx.compose.runtime.LaunchedEffect
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.activity.ComponentActivity
import androidx.compose.ui.platform.LocalContext
import androidx.lifecycle.viewmodel.compose.viewModel
import com.umar.warunggo.ui.transaction.TransactionViewModel
import com.umar.warunggo.ui.profile.ChangePasswordScreen
import com.umar.warunggo.ui.profile.EditProfileScreen
import com.umar.warunggo.ui.auth.login.ForgotPasswordScreen

/**
 * Main Navigation Graph
 * Manages navigation between all screens in the app
 */
@Composable
fun NavGraph(
    navController: NavHostController = rememberNavController(),
    startDestination: String = Screen.Splash.route,
    modifier: Modifier = Modifier
) {
    val currentBackStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = currentBackStackEntry?.destination?.route
    val notificationViewModel: NotificationViewModel = viewModel()
    val notificationState by notificationViewModel.uiState.collectAsStateWithLifecycle()

    // Muat ulang badge notifikasi secara berkala supaya ikon header di semua
    // halaman menampilkan jumlah notifikasi terbaru (real-time ringan).
    LaunchedEffect(Unit) {
        while (true) {
            notificationViewModel.refreshBadge()
            kotlinx.coroutines.delay(60_000L)
        }
    }
    
    // Screens that should show bottom navigation
    val bottomNavScreens = getBottomNavItems().map { it.route }
    
    val showBottomBar = currentRoute in bottomNavScreens
    
    Scaffold(
        modifier = modifier,
        bottomBar = {
            if (showBottomBar) {
                WarungGoBottomNavBar(
                    navController = navController,
                    currentRoute = currentRoute
                )
            }
        },
        containerColor = MaterialTheme.colorScheme.background
    ) { paddingValues ->
        NavHost(
            navController = navController,
            startDestination = startDestination,
            modifier = if (showBottomBar) Modifier.padding(paddingValues) else Modifier
        ) {
            // ==================== SPLASH ====================
            composable(
                route = Screen.Splash.route,
                exitTransition = { fadeOut() }
            ) {
                SplashScreen(
                    onNavigateToLogin = {
                        navController.navigate(Screen.Login.route) {
                            popUpTo(Screen.Splash.route) { inclusive = true }
                        }
                    },
                    onNavigateToDashboard = {
                        val destination = resolvePostLoginDestination(SessionManager.getUserRole())
                        navController.navigate(destination) {
                            popUpTo(Screen.Splash.route) { inclusive = true }
                        }
                    }
                )
            }
            
            // ==================== AUTH ====================
            composable(
                route = Screen.Login.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                LoginScreen(
                    onLoginSuccess = {
                        val destination = resolvePostLoginDestination(SessionManager.getUserRole())
                        navController.navigate(destination) {
                            popUpTo(Screen.Login.route) { inclusive = true }
                        }
                    },
                    onNavigateToRegister = {
                        navController.navigate(Screen.Register.route)
                    },
                    onNavigateToForgotPassword = { navController.navigate("forgot_password") }
                )
            }

            composable("forgot_password") {
                ForgotPasswordScreen(
                    onNavigateBack = { navController.popBackStack() },
                    onPasswordResetSuccess = {
                        navController.popBackStack()
                    }
                )
            }
            
            composable(
                route = Screen.Register.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                RegisterScreen(
                    onRegisterSuccess = { userEmail ->
                        navController.navigate(Screen.OtpVerification.createRoute(userEmail)) {
                            popUpTo(Screen.Register.route) { inclusive = true }
                        }
                    },
                    onNavigateToLogin = {
                        navController.popBackStack()
                    }
                )
            }

            composable(
                route = Screen.OtpVerification.route,
                arguments = listOf(navArgument("email") { type = NavType.StringType }),
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) { backStackEntry ->
                val email = backStackEntry.arguments?.getString("email") ?: ""

                com.umar.warunggo.ui.auth.register.OtpVerificationScreen(
                    email = email,
                    onVerificationSuccess = { token ->
                        navController.navigate(Screen.Login.route) {
                            popUpTo(Screen.Splash.route) { inclusive = true }
                        }
                    }
                )
            }
            
            // ==================== MAIN SCREENS ====================
            
            // 1. Dashboard
            composable(
                route = Screen.Dashboard.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                DashboardScreen(
                    onNavigateToTransaction = {
                        navController.navigateToBottomBarRoute(Screen.TransactionList.route)
                    },
                    onNavigateToProduct = {
                        navController.navigateToBottomBarRoute(Screen.ProductList.route)
                    },
                    onNavigateToReport = {
                        navController.navigateToBottomBarRoute(Screen.Report.route)
                    },
                    onNavigateToProfile = {
                        navController.navigateToBottomBarRoute(Screen.Account.route)
                    },
                    onNotificationClick = {
                        navController.navigateToBottomBarRoute(Screen.Notifications.route)
                    },
                    onNavigateToTransactionHistory = {
                        navController.navigate(Screen.TransactionHistory.route)
                    },
                    onNavigateToEditProduct = { productId ->
                        navController.navigate(Screen.EditProduct.createRoute(productId))
                    },
                    modifier = Modifier
                )
            }
            
            // 2. Transaction (POS)
            composable(
                route = Screen.TransactionList.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                if (!SessionManager.isKasir()) {
                    LaunchedEffect(Unit) {
                        navController.navigate(Screen.Dashboard.route) {
                            popUpTo(Screen.TransactionList.route) { inclusive = true }
                        }
                    }
                }

                val context = LocalContext.current
                val activityOwner = context as? ComponentActivity

                val transactionViewModel: TransactionViewModel = if (activityOwner != null) {
                    viewModel(viewModelStoreOwner = activityOwner)
                } else {
                    viewModel()
                }

                TransactionScreen(
                    viewModel = transactionViewModel,
                    onNavigateToHistory = { navController.navigate(Screen.TransactionHistory.route) },
                    onNavigateToSettings = { /* handle settings navigation */ },
                    onNotificationClick = { navController.navigate(Screen.Notifications.route) },
                    onProfileClick = { navController.navigateToBottomBarRoute(Screen.Account.route) }
                )
            }

            // Transaction History Route
            composable(
                route = Screen.TransactionHistory.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                TransactionHistoryScreen(
                    onNavigateBack = { navController.popBackStack() },
                    onNavigateToDetail = { transactionId ->
                        // Optional: Navigate to detail if needed
                    },
                    onNotificationClick = { navController.navigate(Screen.Notifications.route) },
                    onProfileClick = { navController.navigateToBottomBarRoute(Screen.Account.route) }
                )
            }
            
            // 3. Product List
            composable(
                route = Screen.ProductList.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                ProductListScreen(
                     onNavigateToAddProduct = {
                        navController.navigate(Screen.AddProduct.route)
                    },
                    onNavigateToEditProduct = { productId ->
                        navController.navigate(Screen.EditProduct.createRoute(productId))
                    },
                    onNotificationClick = { navController.navigate(Screen.Notifications.route) },
                    onProfileClick = { navController.navigateToBottomBarRoute(Screen.Account.route) }
                )
            }
            
            // Add Product
            composable(
                route = Screen.AddProduct.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                AddEditProductScreen(
                    productId = null,
                    onNavigateBack = {
                        navController.popBackStack()
                    }
                )
            }
            
            // Edit Product
            composable(
                route = Screen.EditProduct.route,
                arguments = listOf(navArgument("productId") { type = NavType.StringType }),
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) { backStackEntry ->
                val productId = backStackEntry.arguments?.getString("productId")
                AddEditProductScreen(
                    productId = productId,
                    onNavigateBack = {
                        navController.popBackStack()
                    }
                )
            }
            
            // Product Detail
            composable(
                route = Screen.ProductDetail.route,
                arguments = listOf(navArgument("productId") { type = NavType.StringType }),
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) { backStackEntry ->
                val productId = backStackEntry.arguments?.getString("productId") ?: ""
                ProductDetailScreen(
                    productId = productId,
                    onBackClick = {
                        navController.popBackStack()
                    },
                    onEditClick = { id ->
                        navController.navigate(Screen.EditProduct.createRoute(id))
                    }
                )
            }
            
            // 4. Report
            composable(
                route = Screen.Report.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                if (!SessionManager.isOwner()) {
                    LaunchedEffect(Unit) {
                        navController.navigate(Screen.Dashboard.route) {
                            popUpTo(Screen.Report.route) { inclusive = true }
                        }
                    }
                }
                ReportScreen(
                    onNavigateToTransactionHistory = {
                        navController.navigate(Screen.TransactionHistory.route)
                    },
                    onNotificationClick = { navController.navigate(Screen.Notifications.route) },
                    onProfileClick = { navController.navigateToBottomBarRoute(Screen.Account.route) }
                )
            }
            
            // 5. Account/Profile
            composable(
                route = Screen.Account.route,
                enterTransition = { fadeIn() },
                exitTransition = { fadeOut() }
            ) {
                ProfileScreen(
                    onEditProfile = {
                        navController.navigate(Screen.EditProfile.route)
                    },
                    onEditStore = {
                        navController.navigate(Screen.StoreSettings.route)
                    },
                    onManageStaff = {
                        navController.navigate(Screen.ManageStaff.route)
                    },
                    onChangePassword = {
                        navController.navigate(Screen.ChangePassword.route)
                    },
                    onOpenSettings = { settingId ->
                        when (settingId) {
                            "notifications" -> navController.navigate(Screen.Notifications.route)
                            "store" -> navController.navigate(Screen.StoreSettings.route)
                            "edit_profile" -> navController.navigate(Screen.EditProfile.route)
                            else -> Unit
                        }
                    },
                    onLogout = {
                        navController.navigate(Screen.Login.route) {
                            popUpTo(0) { inclusive = true }
                        }
                    }
                )
            }

            composable(
                route = Screen.StoreSettings.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                StoreSettingsScreen(
                    onBackClick = {
                        navController.popBackStack()
                    }
                )
            }

            // Kelola Staff (owner & co-owner)
            composable(
                route = Screen.ManageStaff.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                StaffManagementScreen(
                    onBackClick = {
                        navController.popBackStack()
                    }
                )
            }

            // Change Profile
            composable(
                route = Screen.EditProfile.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                val context = LocalContext.current
                val activityOwner = context as? ComponentActivity

                // Menggunakan ViewModelStoreOwner activity agar ViewModel tersinkronisasi
                val profileViewModel: com.umar.warunggo.ui.profile.ProfileViewModel = if (activityOwner != null) {
                    viewModel(viewModelStoreOwner = activityOwner)
                } else {
                    viewModel()
                }

                EditProfileScreen(
                    viewModel = profileViewModel,
                    onNavigateBack = {
                        navController.popBackStack()
                    }
                )
            }

            // Change Password
            composable(
                route = Screen.ChangePassword.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                ChangePasswordScreen(
                    onNavigateBack = {
                        navController.popBackStack()
                    }
                )
            }
            
            // Notifications
            composable(
                route = Screen.Notifications.route,
                enterTransition = { fadeIn() + slideInHorizontally { it } },
                exitTransition = { fadeOut() + slideOutHorizontally { it } }
            ) {
                NotificationScreen(
                    viewModel = notificationViewModel,
                    onBackClick = {
                        navController.popBackStack()
                    }
                )
            }
        }
    }
}

/**
 * Bottom Navigation Item
 */
data class BottomNavItem(
    val route: String,
    val title: String,
    val icon: ImageVector,
    val selectedIcon: ImageVector = icon
)

/**
 * Get bottom navigation items based on user role
 */
@Composable
fun getBottomNavItems(): List<BottomNavItem> {
    return buildList {
        add(BottomNavItem(
            route = Screen.Dashboard.route,
            title = "Dashboard",
            icon = Icons.Filled.Home,
            selectedIcon = Icons.Filled.Home
        ))
        if (SessionManager.isKasir()) {
            add(BottomNavItem(
                route = Screen.TransactionList.route,
                title = "Transaksi",
                icon = Icons.Filled.ShoppingCart,
                selectedIcon = Icons.Filled.ShoppingCart
            ))
        }
        add(BottomNavItem(
            route = Screen.ProductList.route,
            title = "Produk",
            icon = Icons.Filled.Inventory,
            selectedIcon = Icons.Filled.Inventory
        ))
        if (SessionManager.isOwner()) {
            add(BottomNavItem(
                route = Screen.Report.route,
                title = "Laporan",
                icon = Icons.Filled.Analytics,
                selectedIcon = Icons.Filled.Analytics
            ))
        }
        add(BottomNavItem(
            route = Screen.Account.route,
            title = "Akun",
            icon = Icons.Filled.Person,
            selectedIcon = Icons.Filled.Person
        ))
    }
}

/**
 * Custom Bottom Navigation Bar - WarungGo Style
 */
@Composable
fun WarungGoBottomNavBar(
    navController: NavHostController,
    currentRoute: String?
) {
    val items = getBottomNavItems()
    
    NavigationBar(
        containerColor = MaterialTheme.colorScheme.surface,
        contentColor = MaterialTheme.colorScheme.onSurface,
        tonalElevation = 8.dp,
        modifier = Modifier
            .clip(RoundedCornerShape(topStart = 16.dp, topEnd = 16.dp))
    ) {
        items.forEach { item ->
            val isSelected = currentRoute == item.route
            
            NavigationBarItem(
                selected = isSelected,
                onClick = {
                    if (currentRoute != item.route) {
                        navController.navigate(item.route) {
                            popUpTo(Screen.Dashboard.route) {
                                saveState = true
                            }
                            launchSingleTop = true
                            restoreState = true
                        }
                    }
                },
                icon = {
                    Icon(
                        imageVector = if (isSelected) item.selectedIcon else item.icon,
                        contentDescription = item.title
                    )
                },
                label = {
                    Text(text = item.title)
                },
                colors = NavigationBarItemDefaults.colors(
                    selectedIconColor = MaterialTheme.colorScheme.primary,
                    selectedTextColor = MaterialTheme.colorScheme.primary,
                    indicatorColor = MaterialTheme.colorScheme.primaryContainer,
                    unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                    unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant
                )
            )
        }
    }
}

// Buka file NavGraph.kt atau buat file Extension baru (misal: NavExtensions.kt)
fun NavHostController.navigateToBottomBarRoute(route: String) {
    if (this.currentDestination?.route != route) {
        this.navigate(route) {
            popUpTo(Screen.Dashboard.route) {
                saveState = true
            }
            launchSingleTop = true
            restoreState = true
        }
    }
}
