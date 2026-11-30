<?php

namespace App\Helpers;

/**
 * Helper class for numeric formatting and Indonesian word conversion ("terbilang").
 *
 * Commonly used on financial receipts, invoices, and official school reports
 * to spell out Rupiah amounts in Indonesian words.
 */
class NumberHelper
{
    /**
     * Convert a numeric value into Indonesian words ("Terbilang Rupiah").
     *
     * Recursively breaks the number down by Indonesian place values
     * (units, teens, tens, hundreds, thousands, millions, billions, trillions).
     *
     * @param  int|float|string  $number  The numeric amount to convert.
     * @return string  The Indonesian word representation of the number.
     */
    public static function terbilang($number): string
    {
        // Ensure a non-negative floating-point value before recursion.
        $number = abs((float) $number);

        // Base vocabulary for numbers 0 through 11.
        $huruf = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima',
            'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'
        ];

        // Recursively construct Indonesian number words by magnitude range.
        if ($number < 12) {
            return $huruf[(int) $number];
        } elseif ($number < 20) {
            // Numbers 12-19 use "<unit> belas".
            return self::terbilang($number - 10) . ' belas';
        } elseif ($number < 100) {
            // Numbers 20-99 use "<tens> puluh <remainder>".
            return self::terbilang((int) ($number / 10)) . ' puluh ' . self::terbilang($number % 10);
        } elseif ($number < 200) {
            // Numbers 100-199 use the special prefix "seratus".
            return 'seratus ' . self::terbilang($number - 100);
        } elseif ($number < 1000) {
            // Numbers 200-999 use "<hundreds> ratus <remainder>".
            return self::terbilang((int) ($number / 100)) . ' ratus ' . self::terbilang($number % 100);
        } elseif ($number < 2000) {
            // Numbers 1,000-1,999 use the special prefix "seribu".
            return 'seribu ' . self::terbilang($number - 1000);
        } elseif ($number < 1000000) {
            // Thousands (2,000 - 999,999).
            return self::terbilang((int) ($number / 1000)) . ' ribu ' . self::terbilang($number % 1000);
        } elseif ($number < 1000000000) {
            // Millions (1,000,000 - 999,999,999).
            return self::terbilang((int) ($number / 1000000)) . ' juta ' . self::terbilang($number % 1000000);
        } elseif ($number < 1000000000000) {
            // Billions (using fmod to avoid 32-bit integer overflow on large numbers).
            return self::terbilang((int) ($number / 1000000000)) . ' milyar ' . self::terbilang(fmod($number, 1000000000));
        } else {
            // Trillions and above.
            return self::terbilang((int) ($number / 1000000000000)) . ' triliun ' . self::terbilang(fmod($number, 1000000000000));
        }
    }
}

// Register a global helper function if it has not already been defined.
if (!function_exists('terbilang')) {
    /**
     * Global shortcut for {@see \App\Helpers\NumberHelper::terbilang()}.
     *
     * Converts a number into trimmed Indonesian words so it can be called
     * directly inside Blade templates without importing NumberHelper.
     *
     * @param  int|float|string  $number  The numeric amount to convert.
     * @return string  Trimmed Indonesian word representation.
     */
    function terbilang($number): string
    {
        return trim(\App\Helpers\NumberHelper::terbilang($number));
    }
}
