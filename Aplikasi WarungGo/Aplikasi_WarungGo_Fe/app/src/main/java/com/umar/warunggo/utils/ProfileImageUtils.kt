package com.umar.warunggo.utils

import com.umar.warunggo.data.api.RetrofitClient

object ProfileImageUtils {

    /**
     * Ubah path foto profil dari backend menjadi URL penuh.
     *
     * Catatan: TIDAK ada penambahan timestamp/query acak di sini. Sebelumnya
     * query `?t=<millis>` membuat URL berubah setiap kali dipanggil sehingga
     * Coil menganggapnya gambar baru -> ikon profil berkedip dan terus reload
     * setiap pindah halaman. Nama file hasil upload Laravel selalu unik, jadi
     * cache aman dipakai tanpa cache-buster.
     */
    fun getFullAvatarUrl(rawUrl: String?): String? {
        if (rawUrl.isNullOrBlank()) return null

        val rootDomain = RetrofitClient.BASE_URL
            .trimEnd('/')
            .removeSuffix("/api")

        return when {
            // 1. URL penuh (Google Account / eksternal)
            rawUrl.startsWith("http://", ignoreCase = true) ||
                rawUrl.startsWith("https://", ignoreCase = true) -> rawUrl

            // 2. Relative path dari Laravel Storage
            rawUrl.startsWith("storage/", ignoreCase = true) -> "$rootDomain/$rawUrl"

            // 3. Path diawali '/storage/'
            rawUrl.startsWith("/storage/", ignoreCase = true) -> "$rootDomain$rawUrl"

            // 4. Hanya nama file, mis. 'profile-photos/xxx.jpg'
            else -> {
                val cleanPath = rawUrl.trimStart('/')
                "$rootDomain/storage/$cleanPath"
            }
        }
    }
}
