package com.umar.warunggo.data.session

import com.umar.warunggo.data.model.Feature
import com.umar.warunggo.data.model.User
import com.umar.warunggo.data.model.UserRole
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

/**
 * Session Manager - Mengelola state user session
 * Singleton untuk akses global ke user data
 */
object SessionManager {
    
    private val _currentUser = MutableStateFlow<User?>(null)
    val currentUser: StateFlow<User?> = _currentUser.asStateFlow()
    
    private val _token = MutableStateFlow<String?>(null)
    val token: StateFlow<String?> = _token.asStateFlow()
    
    private val _isLoggedIn = MutableStateFlow(false)
    val isLoggedIn: StateFlow<Boolean> = _isLoggedIn.asStateFlow()
    
    /**
     * Set user session setelah login
     */
    fun setSession(user: User, token: String) {
        _currentUser.value = user
        _token.value = token
        _isLoggedIn.value = true
    }
    
    /**
     * Clear session saat logout
     */
    fun clearSession() {
        _currentUser.value = null
        _token.value = null
        _isLoggedIn.value = false
        // Badge notifikasi jangan sampai terbawa ke akun berikutnya.
        NotificationBadgeState.reset()
    }
    
    /**
     * Get current user (nullable)
     */
    fun getUser(): User? = _currentUser.value
    
    /**
     * Get current user role
     */
    fun getUserRole(): UserRole? = _currentUser.value?.role
    
    /**
     * Check if user is owner
     */
    fun isOwner(): Boolean = _currentUser.value?.role == UserRole.OWNER

    /**
     * Check if user is kasir
     */
    fun isKasir(): Boolean = _currentUser.value?.role == UserRole.KASIR
    
    /**
     * Check if user has access to feature
     */
    fun hasAccess(feature: Feature): Boolean {
        return _currentUser.value?.hasAccess(feature) ?: false
    }
    
    /**
     * Check if user can access product CRUD
     */
    fun canManageProducts(): Boolean = hasAccess(Feature.PRODUCT_CRUD)
    
    /**
     * Check if user can access expenses
     */
    fun canAccessExpenses(): Boolean = hasAccess(Feature.EXPENSE)
    
    /**
     * Check if user can access reports
     */
    fun canAccessReports(): Boolean = hasAccess(Feature.REPORT)
}
