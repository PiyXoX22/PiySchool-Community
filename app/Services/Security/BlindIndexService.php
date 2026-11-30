<?php

namespace App\Services\Security;

/**
 * Cryptographic blind-index generator for searchable encrypted database columns.
 *
 * Allows the application to perform exact-match lookups (for example on sensitive
 * national ID numbers such as NIK or KK) without storing plaintext values in the database.
 */
class BlindIndexService
{
    /**
     * Generate a secure HMAC-SHA256 blind-index hash for exact-match searches
     * on encrypted fields without leaking the plaintext value in the database.
     *
     * @param string|null $value Plaintext value to hash (e.g., NIK or Family Card number).
     * @return string|null Lowercase hex HMAC-SHA256 hash, or null if input is empty.
     */
    public static function hash(?string $value): ?string
    {
        // Return null for empty/whitespace-only inputs so nullable DB columns remain null.
        if ($value === null || trim($value) === '') {
            return null;
        }

        // Normalize input by stripping spaces, hyphens, and dots, then lowercasing for consistent matching.
        $normalized = strtolower(trim(preg_replace('/[\s\-\.]/', '', $value)));

        // Derive the secret server-side HMAC key from Laravel's APP_KEY configuration.
        $salt = config('app.key');
        if (str_starts_with($salt, 'base64:')) {
            $salt = base64_decode(substr($salt, 7));
        }

        // Compute deterministic keyed hash so identical inputs yield the same searchable token.
        return hash_hmac('sha256', $normalized, $salt);
    }
}
