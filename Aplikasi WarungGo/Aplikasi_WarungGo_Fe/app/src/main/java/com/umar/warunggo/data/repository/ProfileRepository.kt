package com.umar.warunggo.data.repository

import com.umar.warunggo.data.api.ApiService
import com.umar.warunggo.data.api.RetrofitClient
import com.google.gson.Gson
import com.google.gson.JsonObject
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

object ProfileRepository {

    private val apiService = RetrofitClient.instance
    private val gson = Gson()

    suspend fun updatePassword(
        currentPassword: String,
        newPassword: String,
        confirmPassword: String
    ): Result<Unit> {
        return withContext(Dispatchers.IO) {
            try {
                val response = apiService.updatePassword(
                    currentPassword = currentPassword,
                    password = newPassword,
                    passwordConfirmation = confirmPassword
                )

                if (response.isSuccessful && response.body()?.success == true) {
                    Result.success(Unit)
                } else {
                    val errorMsg = parseErrorMessage(response.code(), response.errorBody()?.string())
                        ?: response.body()?.message?.takeIf { it.isNotBlank() }
                        ?: "Gagal memperbarui password"
                    Result.failure(Exception(errorMsg))
                }
            } catch (e: Exception) {
                Result.failure(e)
            }
        }
    }

    /**
     * Parse body error Laravel (422/400) menjadi pesan yang ramah dibaca.
     *
     * Format umum Laravel:
     * { "success": false, "message": "...", "errors": { "password": ["...", "..."] } }
     */
    private fun parseErrorMessage(code: Int, rawBody: String?): String? {
        if (rawBody.isNullOrBlank()) return null

        return try {
            val json = gson.fromJson(rawBody, JsonObject::class.java)

            val errors = json.getAsJsonObject("errors")
            if (errors != null && errors.entrySet().isNotEmpty()) {
                // Ambil pesan pertama dari field pertama (Laravel mengurutkan per field)
                val firstField = errors.entrySet().first()
                if (firstField.value.isJsonArray && firstField.value.asJsonArray.size() > 0) {
                    val detail = firstField.value.asJsonArray.get(0)?.asString
                    if (!detail.isNullOrBlank()) return detail
                } else if (firstField.value.isJsonPrimitive && firstField.value.asJsonPrimitive.isString) {
                    val detail = firstField.value.asString
                    if (detail.isNotBlank()) return detail
                }
            }

            val message = json.get("message")?.takeIf { it.isJsonPrimitive }?.asString
            when {
                !message.isNullOrBlank() -> message
                code == 422 -> "Data yang dikirim tidak valid. Periksa kembali password Anda."
                else -> null
            }
        } catch (e: Exception) {
            // Bukan JSON (mis. HTML error page) -> jangan tampilkan HTML mentah
            if (code == 422) "Password tidak valid. Periksa kembali password Anda." else null
        }
    }
}
