package com.umar.warunggo.ui.components

import android.app.Application
import android.util.Log
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Check
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.android.gms.tasks.Tasks
import com.google.android.recaptcha.Recaptcha
import com.google.android.recaptcha.RecaptchaAction
import com.google.android.recaptcha.RecaptchaTasksClient
import com.umar.warunggo.BuildConfig
import com.umar.warunggo.R
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.util.concurrent.ExecutionException
import java.util.concurrent.TimeUnit

private const val TAG = "RecaptchaCheckbox"

// Warna & ukuran mengikuti widget reCAPTCHA v2 bawaan Google (tema light).
private val WidgetBorderColor = Color(0xFFD3D3D3)
private val WidgetBackgroundColor = Color(0xFFFFFFFF)
private val WidgetLabelColor = Color(0xFF000000)
private val WidgetSubLabelColor = Color(0xFF555555)
private val CheckboxBorderColor = Color(0xFFC1C1C1)
private val CheckboxBackgroundColor = Color(0xFFF9F9F9)
private val CheckmarkColor = Color(0xFF0F9D58)
private val WidgetErrorColor = Color(0xFFD93025)

/**
 * Status verifikasi captcha.
 */
private enum class CaptchaStatus { IDLE, VERIFYING, VERIFIED, FAILED }

/**
 * Widget captcha Google reCAPTCHA dengan tampilan persis seperti widget
 * "Saya bukan robot" bawaan Google (kotak putih 302x76, checkbox abu-abu,
 * logo reCAPTCHA + "Privasi - Ketentuan" di sisi kanan).
 *
 * Catatan teknis: site key aplikasi ini adalah key reCAPTCHA Enterprise untuk
 * platform Android, sehingga Google menolak merender widget JS-nya di WebView
 * ("Invalid domain for site key"). Karena itu tampilan widget digambar langsung
 * di Compose, sedangkan verifikasi tetap dijalankan oleh SDK resmi
 * com.google.android.recaptcha (token lalu divalidasi ulang di backend Laravel).
 *
 * User tetap wajib MENGKLIK kotak "Saya bukan robot".
 *
 * @param action aksi reCAPTCHA (LOGIN / SIGNUP / custom) yang dijalankan SDK.
 * @param resetKey ubah nilainya (mis. increment) untuk mengembalikan widget ke
 *        kondisi belum dicentang. Token captcha hanya bisa dipakai sekali.
 * @param isError bila true, widget diberi garis merah dan pesan peringatan.
 * @param onTokenChanged dipanggil dengan token captcha setelah berhasil, atau
 *        null saat dicentang ulang / gagal / di-reset.
 */
@Composable
fun RecaptchaCheckbox(
    modifier: Modifier = Modifier,
    siteKey: String = BuildConfig.RECAPTCHA_SITE_KEY,
    action: RecaptchaAction = RecaptchaAction.LOGIN,
    resetKey: Int = 0,
    enabled: Boolean = true,
    isError: Boolean = false,
    onTokenChanged: (String?) -> Unit,
) {
    val context = LocalContext.current
    val uriHandler = LocalUriHandler.current
    val scope = rememberCoroutineScope()
    val currentOnTokenChanged by rememberUpdatedState(onTokenChanged)

    var status by remember { mutableStateOf(CaptchaStatus.IDLE) }
    var errorMessage by remember { mutableStateOf<String?>(null) }
    var client by remember { mutableStateOf<RecaptchaTasksClient?>(null) }

    fun verifyCaptcha() {
        if (!enabled || status == CaptchaStatus.VERIFYING || status == CaptchaStatus.VERIFIED) return

        status = CaptchaStatus.VERIFYING
        errorMessage = null
        currentOnTokenChanged(null)

        scope.launch {
            try {
                val application = context.applicationContext as Application

                val recaptchaClient = client ?: withContext(Dispatchers.IO) {
                    Tasks.await(
                        Recaptcha.getTasksClient(application, siteKey),
                        25,
                        TimeUnit.SECONDS
                    )
                }.also { client = it }

                val token = withContext(Dispatchers.IO) {
                    Tasks.await(
                        recaptchaClient.executeTask(action),
                        25,
                        TimeUnit.SECONDS
                    )
                }

                Log.d(TAG, "captcha token diterima")
                status = CaptchaStatus.VERIFIED
                errorMessage = null
                currentOnTokenChanged(token)
            } catch (e: Exception) {
                val root = if (e is ExecutionException) e.cause ?: e else e
                Log.e(TAG, "captcha gagal: ${root.message}", root)
                status = CaptchaStatus.FAILED
                errorMessage = root.message ?: "Verifikasi captcha gagal."
                currentOnTokenChanged(null)
            }
        }
    }

    // Reset ke kondisi belum dicentang (token captcha hanya bisa dipakai sekali).
    LaunchedEffect(resetKey) {
        if (resetKey > 0) {
            status = CaptchaStatus.IDLE
            errorMessage = null
            onTokenChanged(null)
        }
    }

    Column(modifier = modifier.fillMaxWidth()) {
        Box(
            modifier = Modifier.fillMaxWidth(),
            contentAlignment = Alignment.CenterStart
        ) {
            // Kartu widget reCAPTCHA (tampilan bawaan Google, tema light)
            Row(
                modifier = Modifier
                    .widthIn(max = 302.dp)
                    .fillMaxWidth()
                    .heightIn(min = 76.dp)
                    .shadow(elevation = 1.dp, shape = RoundedCornerShape(3.dp), clip = false)
                    .clip(RoundedCornerShape(3.dp))
                    .background(WidgetBackgroundColor)
                    .border(
                        width = if (isError || status == CaptchaStatus.FAILED) 2.dp else 1.dp,
                        color = if (isError || status == CaptchaStatus.FAILED) WidgetErrorColor
                        else WidgetBorderColor,
                        shape = RoundedCornerShape(3.dp)
                    )
                    .clickable(enabled = enabled && status != CaptchaStatus.VERIFIED) {
                        verifyCaptcha()
                    }
                    .padding(horizontal = 12.dp, vertical = 8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                CaptchaCheckboxSquare(status = status)

                Spacer(modifier = Modifier.width(12.dp))

                Text(
                    text = when (status) {
                        CaptchaStatus.VERIFYING -> "Memverifikasi..."
                        CaptchaStatus.VERIFIED -> "Terverifikasi"
                        else -> "Saya bukan robot"
                    },
                    fontSize = 14.sp,
                    lineHeight = 18.sp,
                    color = WidgetLabelColor,
                    maxLines = 2
                )

                Spacer(modifier = Modifier.weight(1f))

                Column(
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.Center,
                    modifier = Modifier.padding(start = 8.dp)
                ) {
                    Image(
                        painter = painterResource(id = R.drawable.recaptcha_logo),
                        contentDescription = "reCAPTCHA",
                        modifier = Modifier.size(32.dp)
                    )
                    Spacer(modifier = Modifier.height(2.dp))
                    Text(
                        text = "reCAPTCHA",
                        fontSize = 9.sp,
                        lineHeight = 11.sp,
                        color = WidgetSubLabelColor
                    )
                    Text(
                        text = "Privasi - Ketentuan",
                        fontSize = 7.sp,
                        lineHeight = 9.sp,
                        color = WidgetSubLabelColor,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.clickable {
                            runCatching {
                                uriHandler.openUri("https://www.google.com/intl/id/policies/privacy/")
                            }
                        }
                    )
                }
            }
        }

        val warning = when {
            status == CaptchaStatus.FAILED ->
                errorMessage ?: "Verifikasi captcha gagal, silakan coba lagi."
            isError -> "Captcha belum dicentang. Centang \"Saya bukan robot\" untuk melanjutkan."
            else -> null
        }

        if (warning != null) {
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = warning,
                fontSize = 11.sp,
                color = WidgetErrorColor,
                modifier = Modifier.padding(start = 2.dp)
            )
        }
    }
}

/**
 * Kotak checkbox di dalam widget captcha (28x28 seperti widget Google).
 */
@Composable
private fun CaptchaCheckboxSquare(status: CaptchaStatus) {
    Box(
        modifier = Modifier
            .size(28.dp)
            .clip(RoundedCornerShape(2.dp))
            .background(CheckboxBackgroundColor)
            .border(
                width = 2.dp,
                color = if (status == CaptchaStatus.VERIFIED) CheckmarkColor else CheckboxBorderColor,
                shape = RoundedCornerShape(2.dp)
            ),
        contentAlignment = Alignment.Center
    ) {
        when (status) {
            CaptchaStatus.VERIFYING -> CircularProgressIndicator(
                modifier = Modifier.size(18.dp),
                strokeWidth = 2.dp,
                color = Color(0xFF4285F4)
            )

            CaptchaStatus.VERIFIED -> Icon(
                imageVector = Icons.Filled.Check,
                contentDescription = "Terverifikasi",
                tint = CheckmarkColor,
                modifier = Modifier.size(20.dp)
            )

            else -> Unit
        }
    }
}
