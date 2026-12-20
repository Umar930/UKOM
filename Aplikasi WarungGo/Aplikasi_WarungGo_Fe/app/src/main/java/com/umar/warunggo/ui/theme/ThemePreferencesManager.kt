package com.umar.warunggo.ui.theme

import android.content.Context
import android.content.SharedPreferences
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update

enum class ThemeModeSetting {
    SYSTEM,
    LIGHT,
    DARK
}

enum class AccentPaletteSetting {
    GREEN,
    BLUE,
    ORANGE,
    TEAL
}

data class ThemePreferences(
    val themeMode: ThemeModeSetting = ThemeModeSetting.DARK,
    val accentPalette: AccentPaletteSetting = AccentPaletteSetting.GREEN
)

object ThemePreferencesManager {
    private const val PREFS_NAME = "warunggo_theme_preferences"
    private const val KEY_THEME_MODE = "theme_mode"
    private const val KEY_ACCENT_PALETTE = "accent_palette"

    private lateinit var preferences: SharedPreferences

    private val _settings = MutableStateFlow(ThemePreferences())
    val settings: StateFlow<ThemePreferences> = _settings.asStateFlow()

    fun initialize(context: Context) {
        if (!::preferences.isInitialized) {
            preferences = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            _settings.value = ThemePreferences(
                themeMode = runCatching {
                    ThemeModeSetting.valueOf(preferences.getString(KEY_THEME_MODE, ThemeModeSetting.DARK.name) ?: ThemeModeSetting.DARK.name)
                }.getOrDefault(ThemeModeSetting.DARK),
                accentPalette = runCatching {
                    AccentPaletteSetting.valueOf(preferences.getString(KEY_ACCENT_PALETTE, AccentPaletteSetting.GREEN.name) ?: AccentPaletteSetting.GREEN.name)
                }.getOrDefault(AccentPaletteSetting.GREEN)
            )
        }
    }

    fun setThemeMode(themeMode: ThemeModeSetting) {
        updateSettings { it.copy(themeMode = themeMode) }
    }

    fun setAccentPalette(accentPalette: AccentPaletteSetting) {
        updateSettings { it.copy(accentPalette = accentPalette) }
    }

    private fun updateSettings(transform: (ThemePreferences) -> ThemePreferences) {
        if (!::preferences.isInitialized) return

        val updated = transform(_settings.value)
        _settings.value = updated
        preferences.edit()
            .putString(KEY_THEME_MODE, updated.themeMode.name)
            .putString(KEY_ACCENT_PALETTE, updated.accentPalette.name)
            .apply()
    }
}