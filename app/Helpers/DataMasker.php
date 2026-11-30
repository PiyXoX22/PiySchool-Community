<?php

namespace App\Helpers;

/**
 * Utility class for masking sensitive personal and financial identifiers.
 *
 * Used across views, tables, and logs to hide the middle or leading characters
 * of sensitive numbers (such as NIK, KK, bank accounts, and phone numbers)
 * so casual onlookers cannot read the full values ("shoulder surfing").
 */
class DataMasker
{
    /**
     * Mask a 16-digit Indonesian National Identity Number (NIK).
     *
     * Keeps the first 4 digits (regional code) and last 4 digits visible,
     * while replacing the middle digits with asterisks (`*`).
     * Example: `3201012345670001` -> `3201********0001`.
     *
     * @param  string|null  $nik  The raw NIK value to mask.
     * @return string  The masked NIK string, or `'-'` if empty.
     */
    public static function maskNik(?string $nik): string
    {
        // Return a placeholder dash when no value is provided.
        if (empty($nik)) {
            return '-';
        }

        // Remove surrounding whitespace and measure total character length.
        $clean = trim((string) $nik);
        $len = strlen($clean);

        // If the input is too short to safely show 8 characters, mask everything.
        if ($len < 8) {
            return str_repeat('*', $len);
        }

        // Show the first 4 digits (region code) and last 4 digits, masking the middle section.
        $start = substr($clean, 0, 4);
        $end = substr($clean, -4);
        $middleLength = max(4, $len - 8);

        return $start . str_repeat('*', $middleLength) . $end;
    }

    /**
     * Mask an Indonesian Family Card number (Kartu Keluarga / KK).
     *
     * Uses the same 16-digit masking format as {@see self::maskNik()}.
     * Example: `3201012345670002` -> `3201********0002`.
     *
     * @param  string|null  $kk  The raw KK number to mask.
     * @return string  The masked KK string, or `'-'` if empty.
     */
    public static function maskKk(?string $kk): string
    {
        // Delegate directly to maskNik() because KK shares the 16-digit structure.
        return self::maskNik($kk);
    }

    /**
     * Mask a bank account number, leaving only the last 4 digits visible.
     *
     * Example: `1234567890` -> `******7890`.
     *
     * @param  string|null  $account  The raw bank account number.
     * @return string  The masked account number, or `'-'` if empty.
     */
    public static function maskBankAccount(?string $account): string
    {
        // Return a placeholder dash when the account number is empty.
        if (empty($account)) {
            return '-';
        }

        // Trim whitespace and calculate length.
        $clean = trim((string) $account);
        $len = strlen($clean);

        // If 4 characters or fewer, mask the entire string so nothing leaks.
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        // Replace all leading characters with asterisks and reveal only the last 4 digits.
        return str_repeat('*', $len - 4) . substr($clean, -4);
    }

    /**
     * Mask a phone or WhatsApp number.
     *
     * Keeps the first 4 digits (prefix/operator code) and last 4 digits visible.
     * Example: `081234567890` -> `0812****7890`.
     *
     * @param  string|null  $phone  The raw phone or WhatsApp number.
     * @return string  The masked phone number, or `'-'` if empty.
     */
    public static function maskPhone(?string $phone): string
    {
        // Return a placeholder dash when no phone number is present.
        if (empty($phone)) {
            return '-';
        }

        // Normalize whitespace and measure character length.
        $clean = trim((string) $phone);
        $len = strlen($clean);

        // For very short phone strings (6 chars or less), mask every character.
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        // Keep the first 4 and last 4 digits readable and mask the middle digits.
        $start = substr($clean, 0, 4);
        $end = substr($clean, -4);
        $middleLength = max(2, $len - 8);

        return $start . str_repeat('*', $middleLength) . $end;
    }
}
