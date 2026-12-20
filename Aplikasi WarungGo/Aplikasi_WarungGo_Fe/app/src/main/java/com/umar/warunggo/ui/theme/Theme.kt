package com.umar.warunggo.ui.theme

import android.app.Activity
import android.os.Build
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.dynamicDarkColorScheme
import androidx.compose.material3.dynamicLightColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.SideEffect
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

private data class AccentPalette(
    val primary: Color,
    val primaryContainer: Color,
    val secondary: Color,
    val secondaryContainer: Color,
    val surfaceVariant: Color,
    val outline: Color,
    val outlineVariant: Color
)

private fun resolveAccentPalette(setting: AccentPaletteSetting): AccentPalette {
    return when (setting) {
        AccentPaletteSetting.BLUE -> AccentPalette(
            primary = AccentBlue,
            primaryContainer = Color(0xFF1565C0),
            secondary = SecondaryTeal,
            secondaryContainer = SecondaryTealDark,
            surfaceVariant = CardDark,
            outline = BorderDark,
            outlineVariant = DividerDark
        )
        AccentPaletteSetting.ORANGE -> AccentPalette(
            primary = AccentOrange,
            primaryContainer = Color(0xFFE65100),
            secondary = AccentAmber,
            secondaryContainer = Color(0xFFFFB300),
            surfaceVariant = CardDark,
            outline = BorderDark,
            outlineVariant = DividerDark
        )
        AccentPaletteSetting.TEAL -> AccentPalette(
            primary = SecondaryTeal,
            primaryContainer = SecondaryTealDark,
            secondary = AccentBlue,
            secondaryContainer = Color(0xFF1565C0),
            surfaceVariant = CardDark,
            outline = BorderDark,
            outlineVariant = DividerDark
        )
        AccentPaletteSetting.GREEN -> AccentPalette(
            primary = PrimaryGreen,
            primaryContainer = PrimaryGreenDark,
            secondary = SecondaryTeal,
            secondaryContainer = SecondaryTealDark,
            surfaceVariant = CardDark,
            outline = BorderDark,
            outlineVariant = DividerDark
        )
    }
}

private fun buildDarkScheme(palette: AccentPalette) = darkColorScheme(
    primary = palette.primary,
    onPrimary = Color.White,
    primaryContainer = palette.primaryContainer,
    onPrimaryContainer = PrimaryGreenSoft,
    secondary = palette.secondary,
    onSecondary = Color.White,
    secondaryContainer = palette.secondaryContainer,
    onSecondaryContainer = SecondaryTealLight,
    tertiary = AccentOrange,
    onTertiary = Color.White,
    tertiaryContainer = AccentAmber,
    onTertiaryContainer = Color.Black,
    error = DangerRed,
    onError = Color.White,
    errorContainer = Color(0xFF93000A),
    onErrorContainer = Color(0xFFFFDAD6),
    background = BackgroundDark,
    onBackground = TextPrimary,
    surface = SurfaceDark,
    onSurface = TextPrimary,
    surfaceVariant = palette.surfaceVariant,
    onSurfaceVariant = TextSecondary,
    outline = palette.outline,
    outlineVariant = palette.outlineVariant
)

private fun buildLightScheme(palette: AccentPalette) = lightColorScheme(
    primary = palette.primary,
    onPrimary = Color.White,
    primaryContainer = PrimaryGreenLight,
    onPrimaryContainer = PrimaryGreenDark,
    secondary = palette.secondary,
    onSecondary = Color.White,
    secondaryContainer = SecondaryTealLight,
    onSecondaryContainer = SecondaryTealDark,
    tertiary = AccentOrange,
    onTertiary = Color.White,
    tertiaryContainer = AccentAmber,
    onTertiaryContainer = Color.Black,
    error = DangerRed,
    onError = Color.White,
    errorContainer = Color(0xFFFFDAD6),
    onErrorContainer = Color(0xFF410002),
    background = BackgroundLight,
    onBackground = TextPrimaryLight,
    surface = SurfaceLight,
    onSurface = TextPrimaryLight,
    surfaceVariant = CardLight,
    onSurfaceVariant = TextSecondaryLight,
    outline = BorderLight,
    outlineVariant = BorderLight
)

@Composable
fun WarungGoTheme(
    themeMode: ThemeModeSetting = ThemeModeSetting.DARK,
    accentPalette: AccentPaletteSetting = AccentPaletteSetting.GREEN,
    dynamicColor: Boolean = false,
    content: @Composable () -> Unit
) {
    val darkTheme = when (themeMode) {
        ThemeModeSetting.SYSTEM -> isSystemInDarkTheme()
        ThemeModeSetting.LIGHT -> false
        ThemeModeSetting.DARK -> true
    }

    val palette = resolveAccentPalette(accentPalette)

    val colorScheme = when {
        dynamicColor && Build.VERSION.SDK_INT >= Build.VERSION_CODES.S -> {
            val context = LocalContext.current
            if (darkTheme) dynamicDarkColorScheme(context) else dynamicLightColorScheme(context)
        }
        darkTheme -> buildDarkScheme(palette)
        else -> buildLightScheme(palette)
    }

    val view = LocalView.current
    if (!view.isInEditMode) {
        SideEffect {
            val activity = view.context as? Activity
            activity?.let { act ->
                act.window.statusBarColor = colorScheme.background.toArgb()
                WindowCompat.getInsetsController(act.window, view).isAppearanceLightStatusBars = !darkTheme
            }
        }
    }

    MaterialTheme(
        colorScheme = colorScheme,
        typography = Typography,
        shapes = Shapes,
        content = content
    )
}