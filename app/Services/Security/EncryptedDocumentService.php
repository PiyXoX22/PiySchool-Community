<?php

namespace App\Services\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Str;

/**
 * Service for encrypting, decrypting, and securely streaming private documents.
 *
 * Uses AES-256-CBC combined with Encrypt-then-MAC (HMAC-SHA256) so stored files
 * remain confidential at rest and any tampering is detected before decryption.
 */
class EncryptedDocumentService
{
    /**
     * Symmetric cipher algorithm used for document encryption.
     */
    private const CIPHER = 'AES-256-CBC';

    /**
     * Magic file header identifying files encrypted by version 1 of this service.
     */
    private const MAGIC_HEADER = "PIY_ENC_v1\n";

    /**
     * Derive a 32-byte raw binary master key from Laravel's application key (`app.key`).
     *
     * @return string Raw 32-byte SHA-256 digest used as the root key for key derivation.
     */
    protected static function getMasterKey(): string
    {
        // Read the configured APP_KEY and decode it if it uses Laravel's "base64:" prefix.
        $key = config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        // Hash to a fixed 32-byte (256-bit) binary key so AES-256 and HMAC always receive a consistent length.
        return hash('sha256', $key, true); // 32 bytes raw binary key
    }

    /**
     * Encrypt an uploaded file and save it as a `.enc` ciphertext file on a private storage disk.
     *
     * Uses AES-256-CBC + Encrypt-then-MAC (HMAC-SHA256) and embeds file metadata
     * (MIME type, extension, original filename, upload timestamp) inside the encrypted payload.
     *
     * @param UploadedFile $file      The uploaded file instance from an HTTP request.
     * @param string       $directory Target subdirectory inside the storage disk.
     * @param string       $disk      Laravel filesystem disk name (defaults to 'local', i.e. storage/app/private).
     * @return string Relative path to the stored encrypted file.
     *
     * @throws \RuntimeException If OpenSSL encryption fails.
     */
    public function encryptAndStore(UploadedFile $file, string $directory = 'ppdb/encrypted', string $disk = 'local'): string
    {
        // Read the raw bytes and capture original file attributes before encryption.
        $rawContent = file_get_contents($file->getRealPath());
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $originalExtension = strtolower($file->getClientOriginalExtension() ?: 'bin');

        // Encrypt both the file bytes and its metadata into one authenticated binary blob.
        $encryptedPayload = $this->encryptPayload($rawContent, [
            'mime' => $mimeType,
            'ext' => $originalExtension,
            'orig_name' => $file->getClientOriginalName(),
            'uploaded_at' => now()->toIso8601String(),
        ]);

        // Generate a random UUID filename so stored paths do not leak original filenames.
        $fileName = 'doc_' . (string) Str::uuid() . '.enc';
        $fullPath = rtrim($directory, '/') . '/' . $fileName;

        // Write the encrypted payload to the configured private storage disk.
        Storage::disk($disk)->put($fullPath, $encryptedPayload);

        return $fullPath;
    }

    /**
     * Encrypt raw binary plaintext and optional metadata using AES-256-CBC and HMAC-SHA256.
     *
     * Output binary layout:
     * `[MAGIC_HEADER][32-byte salt][IV][32-byte HMAC][AES-256-CBC ciphertext]`
     *
     * @param string               $plaintext Raw file bytes to encrypt.
     * @param array<string, mixed> $metadata  Associative metadata array stored alongside the plaintext.
     * @return string Packed binary payload ready to be written to storage.
     *
     * @throws \RuntimeException If OpenSSL fails to encrypt the payload.
     */
    public function encryptPayload(string $plaintext, array $metadata = []): string
    {
        // Generate a fresh random salt and initialization vector (IV) per file.
        $masterKey = self::getMasterKey();
        $salt = random_bytes(32);
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));

        // Derive separate encryption and MAC keys from the master key and salt (Key Derivation Function).
        $encKey = hash_hmac('sha256', 'enc-key' . $salt, $masterKey, true);
        $macKey = hash_hmac('sha256', 'mac-key' . $salt, $masterKey, true);

        // Encode metadata as JSON and prefix it with a 4-byte unsigned big-endian length header.
        $metaJson = json_encode($metadata);
        $metaLength = pack('N', strlen($metaJson));

        // Encrypt `[4-byte metadata length][metadata JSON][plaintext]` with AES-256-CBC.
        $ciphertext = openssl_encrypt(
            $metaLength . $metaJson . $plaintext,
            self::CIPHER,
            $encKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('Gagal mengenkripsi dokumen dengan AES-256.');
        }

        // Compute HMAC-SHA256 over Salt + IV + Ciphertext (Encrypt-then-MAC pattern).
        $mac = hash_hmac('sha256', $salt . $iv . $ciphertext, $macKey, true);

        // Concatenate header, cryptographic parameters, authentication tag, and ciphertext.
        return self::MAGIC_HEADER . $salt . $iv . $mac . $ciphertext;
    }

    /**
     * Verify integrity and decrypt a binary ciphertext payload in memory.
     *
     * @param string $encryptedData Complete encrypted binary contents read from storage.
     * @return array{
     *     content: string,
     *     metadata: array<string, mixed>,
     *     mime: string,
     *     ext: string,
     *     orig_name: string
     * } Decrypted file content and extracted metadata fields.
     *
     * @throws \RuntimeException  If the magic header is invalid or decryption fails.
     * @throws \SecurityException If the HMAC integrity check fails (tampered or corrupted file).
     */
    public function decryptPayload(string $encryptedData): array
    {
        // Verify that the file starts with the expected magic header before parsing offsets.
        $magicLen = strlen(self::MAGIC_HEADER);
        if (!str_starts_with($encryptedData, self::MAGIC_HEADER)) {
            throw new \RuntimeException('Format berkas terenkripsi tidak valid atau rusak.');
        }

        // Extract the fixed-length salt, cipher IV, 32-byte HMAC, and remaining ciphertext.
        $offset = $magicLen;
        $salt = substr($encryptedData, $offset, 32);
        $offset += 32;

        $ivLen = openssl_cipher_iv_length(self::CIPHER);
        $iv = substr($encryptedData, $offset, $ivLen);
        $offset += $ivLen;

        $mac = substr($encryptedData, $offset, 32);
        $offset += 32;

        $ciphertext = substr($encryptedData, $offset);

        // Re-derive the encryption and MAC keys using the stored salt.
        $masterKey = self::getMasterKey();
        $encKey = hash_hmac('sha256', 'enc-key' . $salt, $masterKey, true);
        $macKey = hash_hmac('sha256', 'mac-key' . $salt, $masterKey, true);

        // Verify the HMAC in constant time before decrypting to prevent padding-oracle or tampering attacks.
        $expectedMac = hash_hmac('sha256', $salt . $iv . $ciphertext, $macKey, true);
        if (!hash_equals($mac, $expectedMac)) {
            throw new \SecurityException('Integritas berkas gagal diverifikasi (HMAC mismatch / file diubah secara ilegal).');
        }

        // Decrypt the authenticated ciphertext back into `[metaLen][metaJson][plaintext]`.
        $decryptedWithMeta = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $encKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($decryptedWithMeta === false) {
            throw new \RuntimeException('Gagal mendekripsi isi berkas dokumen.');
        }

        // Unpack the 4-byte metadata length prefix, decode JSON metadata, and slice the raw file content.
        $metaLen = unpack('N', substr($decryptedWithMeta, 0, 4))[1];
        $metaJson = substr($decryptedWithMeta, 4, $metaLen);
        $metadata = json_decode($metaJson, true) ?: [];
        $plaintext = substr($decryptedWithMeta, 4 + $metaLen);

        return [
            'content' => $plaintext,
            'metadata' => $metadata,
            'mime' => $metadata['mime'] ?? 'application/octet-stream',
            'ext' => $metadata['ext'] ?? 'bin',
            'orig_name' => $metadata['orig_name'] ?? 'document',
        ];
    }

    /**
     * Check whether a file on disk was encrypted by this service.
     *
     * @param string $filePath Relative file path on the storage disk.
     * @param string $disk     Laravel filesystem disk name (defaults to 'local').
     * @return bool True if the file exists and begins with the magic header; otherwise false.
     */
    public function isEncryptedFile(string $filePath, string $disk = 'local'): bool
    {
        if (!Storage::disk($disk)->exists($filePath)) {
            return false;
        }

        // Stream only the magic header bytes instead of loading the entire file into memory.
        $handle = Storage::disk($disk)->readStream($filePath);
        if (!$handle) {
            return false;
        }
        $header = fread($handle, strlen(self::MAGIC_HEADER));
        fclose($handle);

        return $header === self::MAGIC_HEADER;
    }

    /**
     * Decrypt a stored document in memory and stream it directly to the browser.
     *
     * No plaintext temporary file is ever written to disk. Also supports unencrypted
     * legacy files for backward compatibility and applies strict security headers.
     *
     * @param string      $filePath      Relative path of the file on the storage disk.
     * @param string|null $displayName   Optional base filename shown in the browser download/inline header.
     * @param bool        $forceDownload When true, sets `Content-Disposition: attachment`; otherwise `inline`.
     * @param string      $disk          Laravel filesystem disk name (defaults to 'local').
     * @return StreamedResponse HTTP streamed response containing the decrypted document bytes.
     */
    public function streamDecryptedDocument(
        string $filePath, 
        ?string $displayName = null, 
        bool $forceDownload = false,
        string $disk = 'local'
    ): StreamedResponse {
        // Return HTTP 404 immediately if the requested file does not exist on the disk.
        if (!Storage::disk($disk)->exists($filePath)) {
            abort(404, 'Berkas dokumen tidak ditemukan di server.');
        }

        $rawStored = Storage::disk($disk)->get($filePath);

        // Decrypt files containing the modern magic header; fall back to raw streaming for legacy files.
        if (str_starts_with($rawStored, self::MAGIC_HEADER)) {
            $decrypted = $this->decryptPayload($rawStored);
            $content = $decrypted['content'];
            $mime = $decrypted['mime'];
            $ext = $decrypted['ext'];
            $filename = ($displayName ?: ($decrypted['orig_name'] ?? 'dokumen')) . '.' . $ext;
        } else {
            // Backward compatibility: legacy files stored before encryption was enabled.
            $content = $rawStored;
            $mime = Storage::disk($disk)->mimeType($filePath) ?: 'application/octet-stream';
            $ext = pathinfo($filePath, PATHINFO_EXTENSION);
            $filename = ($displayName ?: 'dokumen') . '.' . $ext;
        }

        $disposition = $forceDownload ? 'attachment' : 'inline';

        // Stream the decrypted bytes directly from memory with no-cache and anti-sniffing security headers.
        return response()->stream(
            function () use ($content) {
                echo $content;
            },
            200,
            [
                'Content-Type' => $mime,
                'Content-Length' => strlen($content),
                'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'SAMEORIGIN',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]
        );
    }
}
