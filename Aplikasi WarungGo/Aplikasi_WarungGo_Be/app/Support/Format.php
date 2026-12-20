<?php

namespace App\Support;

/**
 * Helper format angka untuk tampilan panel web.
 */
class Format
{
    /**
     * Format kuantitas (qty terjual / stok) tanpa nol di belakang koma.
     *
     * Contoh:
     * - 4        -> "4"
     * - 1.5      -> "1,5"
     * - 2.250    -> "2,25"
     * - 0.125    -> "0,125"
     */
    public static function qty($value, int $decimals = 3): string
    {
        $value = (float) $value;

        if ($value == floor($value)) {
            return number_format($value, 0, ',', '.');
        }

        $formatted = number_format($value, $decimals, ',', '.');
        $formatted = rtrim($formatted, '0');

        return rtrim($formatted, ',');
    }
}
