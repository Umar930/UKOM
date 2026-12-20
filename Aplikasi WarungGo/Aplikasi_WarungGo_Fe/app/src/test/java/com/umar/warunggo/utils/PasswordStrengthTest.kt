package com.umar.warunggo.utils

import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

/**
 * Unit test untuk aturan kekuatan password & validator terpusat.
 * Memastikan bug "password kuat tertahan di Sedang" tidak muncul lagi.
 */
class PasswordStrengthTest {

    @Test
    fun `password kosong tidak punya level`() {
        assertEquals(PasswordStrength.EMPTY, calculatePasswordStrength(""))
        assertEquals(0, calculatePasswordScore(""))
    }

    @Test
    fun `kurang dari 8 karakter selalu lemah`() {
        // "Ab1!" = 4 karakter, kombinasi lengkap tapi tetap Lemah
        assertEquals(PasswordStrength.WEAK, calculatePasswordStrength("Ab1!"))
        assertEquals(PasswordStrength.WEAK, calculatePasswordStrength("abcdefgh"))
    }

    @Test
    fun `skor rendah tetap lemah`() {
        // "abcdefgh" -> +1 (len>=8) = skor 1 -> Lemah
        assertEquals(1, calculatePasswordScore("abcdefgh"))
        assertEquals(PasswordStrength.WEAK, calculatePasswordStrength("abcdefgh"))
    }

    @Test
    fun `kombinasi minim memenuhi syarat berada di sedang`() {
        // "Abcdefg1" = 8 char, besar+kecil+angka -> skor 3 -> Sedang
        assertEquals(3, calculatePasswordScore("Abcdefg1"))
        assertEquals(PasswordStrength.MEDIUM, calculatePasswordStrength("Abcdefg1"))
    }

    @Test
    fun `password panjang dan lengkap menjadi tinggi`() {
        // 12 char, besar+kecil+angka+simbol -> skor 5 -> Tinggi (bug lama: Sedang)
        assertEquals(5, calculatePasswordScore("WarungGo123!"))
        assertEquals(PasswordStrength.STRONG, calculatePasswordStrength("WarungGo123!"))
    }

    @Test
    fun `panjang lebih dari 12 dengan kombinasi lengkap tetap tinggi`() {
        assertEquals(PasswordStrength.STRONG, calculatePasswordStrength("PasswordSaya2024#"))
        assertEquals(PasswordStrength.STRONG, calculatePasswordStrength("AkuSukaNasiGoreng99$"))
    }

    @Test
    fun `simbol apa pun terdeteksi`() {
        listOf(
            "WarungGo123!", "WarungGo123@", "WarungGo123#", "WarungGo123$",
            "WarungGo123%", "WarungGo123^", "WarungGo123&", "WarungGo123*",
            "WarungGo123-", "WarungGo123_", "WarungGo123?", "WarungGo123+"
        ).forEach { password ->
            assertEquals(
                "Simbol pada '$password' harus dihitung",
                5,
                calculatePasswordScore(password)
            )
            assertEquals(PasswordStrength.STRONG, calculatePasswordStrength(password))
        }
    }

    @Test
    fun `panjang 12 tanpa simbol tetap sedang`() {
        // 12 char, besar+kecil+angka, tanpa simbol -> skor 4 -> Sedang
        assertEquals(4, calculatePasswordScore("WarungGo1234"))
        assertEquals(PasswordStrength.MEDIUM, calculatePasswordStrength("WarungGo1234"))
    }

    @Test
    fun `panjang 8-11 dengan simbol tetap sedang`() {
        // 10 char lengkap -> skor 4 -> Sedang (Tinggi butuh >= 12)
        assertEquals(4, calculatePasswordScore("WarungG1!"))
        assertEquals(PasswordStrength.MEDIUM, calculatePasswordStrength("WarungG1!"))
    }

    @Test
    fun `validator menolak password tidak memenuhi syarat minimum`() {
        assertEquals(AuthValidator.MSG_PASSWORD_EMPTY, AuthValidator.validatePassword(""))
        assertEquals(AuthValidator.MSG_PASSWORD_TOO_SHORT, AuthValidator.validatePassword("Ab1!"))
        assertEquals(AuthValidator.MSG_PASSWORD_WEAK_CHARSET, AuthValidator.validatePassword("abcdefg1"))
        assertEquals(AuthValidator.MSG_PASSWORD_WEAK_CHARSET, AuthValidator.validatePassword("ABCDEFG1"))
        assertEquals(AuthValidator.MSG_PASSWORD_WEAK_CHARSET, AuthValidator.validatePassword("Abcdefgh"))
        assertNull(AuthValidator.validatePassword("Abcdefg1"))
    }

    @Test
    fun `validator konfirmasi password`() {
        assertEquals(AuthValidator.MSG_CONFIRM_EMPTY, AuthValidator.validateConfirmPassword("Abcdefg1", ""))
        assertEquals(
            AuthValidator.MSG_CONFIRM_MISMATCH,
            AuthValidator.validateConfirmPassword("Abcdefg1", "Abcdefg2")
        )
        assertNull(AuthValidator.validateConfirmPassword("Abcdefg1", "Abcdefg1"))
    }

    @Test
    fun `password baru tidak boleh sama dengan password lama`() {
        assertEquals(
            AuthValidator.MSG_PASSWORD_REUSED,
            AuthValidator.validateNewPasswordNotSameAsOld("Abcdefg1", "Abcdefg1")
        )
        assertNull(AuthValidator.validateNewPasswordNotSameAsOld("Abcdefg1", "Abcdefg2"))
        assertNull(AuthValidator.validateNewPasswordNotSameAsOld("", "Abcdefg2"))
    }
}
