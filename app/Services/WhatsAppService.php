<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessageJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Lightweight optional WhatsApp notification adapter for PiySchool Community Edition.
 *
 * Disabled by default unless `WHATSAPP_API_URL` and `WHATSAPP_API_KEY` are configured in `.env`.
 * Includes SSRF URL validation, Indonesian phone normalization (`628...`), synchronous delivery,
 * queued background delivery, and formatted templates for attendance and library reminders.
 */
class WhatsAppService
{
    /**
     * Base URL or endpoint of the external WhatsApp HTTP gateway.
     *
     * @var string|null
     */
    protected ?string $url;

    /**
     * Bearer API token used to authenticate requests to the WhatsApp gateway.
     *
     * @var string|null
     */
    protected ?string $apiKey;

    /**
     * Initialize the service with gateway credentials from `config/services.php`.
     */
    public function __construct()
    {
        $this->url = config('services.whatsapp.url');
        $this->apiKey = config('services.whatsapp.api_key');
    }

    /**
     * Determine whether both the WhatsApp gateway URL and API key are configured.
     *
     * @return bool True when the adapter is ready to send messages.
     */
    public function isConfigured(): bool
    {
        return !empty($this->url) && !empty($this->apiKey);
    }

    /**
     * Check whether WhatsApp is configured and a specific notification channel is enabled.
     *
     * @param string $channel Channel key under `services.whatsapp.channels` (e.g. `attendance_alerts`).
     * @return bool True if both global credentials and the requested channel flag are active.
     */
    public function isChannelEnabled(string $channel): bool
    {
        return $this->isConfigured()
            && (bool) config("services.whatsapp.channels.{$channel}", false);
    }

    /**
     * Validate that a gateway URL is safe against Server-Side Request Forgery (SSRF).
     *
     * Blocks non-HTTP(S) schemes, cloud metadata endpoints, and—outside local/testing
     * environments—non-HTTPS URLs, localhost aliases, and private/reserved IP ranges.
     *
     * @param string|null $url Candidate WhatsApp gateway URL to validate.
     * @return bool True if the URL passes all safety checks.
     */
    public static function isSafeGatewayUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        // Parse scheme and host to ensure we only allow valid HTTP/HTTPS destinations.
        $parsed = parse_url(trim($url));
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        // Always block cloud instance metadata endpoints (AWS/GCP/Azure link-local addresses).
        if ($host === '169.254.169.254' || $host === 'metadata.google.internal' || str_starts_with($host, '169.254.')) {
            return false;
        }

        // In production/staging, enforce HTTPS and reject loopback or private network hosts.
        if (!app()->environment(['local', 'testing'])) {
            if ($scheme !== 'https' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
                return false;
            }
            if (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normalize an Indonesian mobile phone number into international `628...` format.
     *
     * @param string|null $phone Raw phone input (e.g., `0812-3456-7890`, `+62 812...`, or `812...`).
     * @return string|null Sanitized `628...` number (10-15 digits), or null if invalid.
     */
    public function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Strip all non-digit characters such as spaces, dashes, and '+' signs.
        $clean = preg_replace('/\D/', '', $phone);
        if (empty($clean)) {
            return null;
        }

        // Convert common Indonesian local prefixes (08..., 8..., or 0...) to country code 62.
        if (str_starts_with($clean, '08')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        } elseif (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        }

        // Validate that the final result is a valid Indonesian mobile number (628... and 10-15 digits).
        $len = strlen($clean);
        if (!str_starts_with($clean, '628') || $len < 10 || $len > 15) {
            return null;
        }

        return $clean;
    }

    /**
     * Perform safety checks and send a plain-text WhatsApp message directly via HTTP POST.
     *
     * @param string               $to      Recipient phone number (raw or formatted).
     * @param string               $text    Message body to deliver.
     * @param array<string, mixed> $options Optional extra delivery parameters (reserved for future use).
     * @return bool True if the gateway accepted the message with a 2xx HTTP status.
     */
    public function sendDirectlyWithSafety(string $to, string $text, array $options = []): bool
    {
        // Abort early if credentials are missing or the gateway URL fails SSRF validation.
        if (!$this->isConfigured() || !self::isSafeGatewayUrl($this->url)) {
            return false;
        }

        // Normalize and validate the recipient phone number before calling the external API.
        $formattedTo = $this->formatPhoneNumber($to);
        if (!$formattedTo) {
            return false;
        }

        try {
            // Support both full endpoint URLs (containing /api/ or /send) and base gateway URLs.
            $apiUrl = trim((string) $this->url);
            $endpoint = (str_contains($apiUrl, '/api/') || str_contains($apiUrl, '/send'))
                ? $apiUrl
                : (rtrim($apiUrl, '/') . '/api/messages/text');

            // Send the JSON payload with a 10-second timeout so a slow gateway cannot hang the request.
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . trim((string) $this->apiKey),
                'Content-Type' => 'application/json',
            ])->timeout(10)->post($endpoint, [
                'to' => $formattedTo,
                'text' => $text,
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            // Log gateway connection errors as warnings without breaking the caller's workflow.
            Log::warning('WhatsAppService: Gagal terhubung ke gateway WA: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a plain-text WhatsApp message synchronously if the service is configured.
     *
     * @param string               $to      Recipient phone number.
     * @param string               $text    Message content.
     * @param array<string, mixed> $options Optional delivery parameters.
     * @return bool True on successful delivery, false if unconfigured or failed.
     */
    public function sendText(string $to, string $text, array $options = []): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        return $this->sendDirectlyWithSafety($to, $text, $options);
    }

    /**
     * Dispatch a background queue job to send a WhatsApp message asynchronously.
     *
     * @param string               $to           Recipient phone number.
     * @param string               $text         Message content.
     * @param int                  $delaySeconds Optional delay in seconds before processing the job.
     * @param array<string, mixed> $options      Optional delivery parameters passed to the job.
     * @return void
     */
    public function queueText(string $to, string $text, int $delaySeconds = 0, array $options = []): void
    {
        if (!$this->isConfigured()) {
            return;
        }

        // Create the queued job and apply a delay when scheduled delivery is requested.
        $job = new SendWhatsAppMessageJob($to, $text, $options);
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }
        dispatch($job);
    }

    /**
     * Send a formatted student attendance notification to a parent or guardian.
     *
     * Returns `true` immediately when the `attendance_alerts` channel is disabled
     * so optional notifications do not block normal attendance recording.
     *
     * @param string      $to          Parent/guardian phone number.
     * @param string      $studentName Full name of the student.
     * @param string      $className   Student's classroom name.
     * @param string      $date        Formatted attendance date.
     * @param string      $status      Attendance status key (`absent`, `sick`, `permission`, `late`, `present`).
     * @param string|null $notes       Optional teacher remark.
     * @param string      $parentName  Display name of the parent/guardian.
     * @return bool True if the channel is disabled (no-op) or the message sent successfully.
     */
    public function sendAttendanceAlert(
        string $to,
        string $studentName,
        string $className,
        string $date,
        string $status,
        ?string $notes = null,
        string $parentName = 'Wali Murid'
    ): bool {
        // Skip silently when the attendance alert channel is disabled in configuration.
        if (!$this->isChannelEnabled('attendance_alerts')) {
            return true;
        }

        // Map internal attendance status codes to human-readable Indonesian labels.
        $statusLabels = [
            'absent' => 'ALPA (Tidak Masuk Tanpa Keterangan)',
            'sick' => 'SAKIT',
            'permission' => 'IZIN',
            'late' => 'HADIR TERLAMBAT',
            'present' => 'HADIR TEPAT WAKTU',
        ];
        $statusText = $statusLabels[$status] ?? strtoupper($status);
        $catatanText = $notes ? "\n• Catatan Guru : {$notes}" : '';

        // Build the WhatsApp markdown-formatted attendance message.
        $message = "*Pemberitahuan Presensi Siswa*\n\n"
            . "Yth. {$parentName},\n"
            . "Catatan presensi Ananda *{$studentName}* (Kelas *{$className}*):\n"
            . "• Tanggal : {$date}\n"
            . "• Status : *{$statusText}*{$catatanText}";

        return $this->sendText($to, $message);
    }

    /**
     * Send an overdue book return reminder to a library borrower.
     *
     * Returns `true` immediately when the `library_overdue` channel is disabled.
     *
     * @param string           $to           Borrower phone number.
     * @param string           $borrowerName Name of the borrower.
     * @param string           $bookTitle    Title of the borrowed book.
     * @param string           $dueDate      Formatted due date string.
     * @param int              $daysLate     Number of days past the due date.
     * @param float|int|string $fineAmount   Estimated late fine in IDR.
     * @param string           $schoolName   School or library display name.
     * @return bool True if the channel is disabled (no-op) or the message sent successfully.
     */
    public function sendLibraryOverdueNotice(
        string $to,
        string $borrowerName,
        string $bookTitle,
        string $dueDate,
        int $daysLate = 0,
        float|int|string $fineAmount = 0,
        string $schoolName = 'Perpustakaan Sekolah'
    ): bool {
        // Skip silently when library overdue notifications are disabled.
        if (!$this->isChannelEnabled('library_overdue')) {
            return true;
        }

        // Format optional fine amount (Rupiah) and overdue day count for the reminder text.
        $numFine = (float) $fineAmount;
        $fineText = $numFine > 0 ? "\n• Estimasi Denda : Rp " . number_format($numFine, 0, ',', '.') : '';
        $daysText = $daysLate > 0 ? " (Terlambat {$daysLate} hari)" : '';

        // Build the WhatsApp markdown-formatted overdue notice.
        $message = "*Pengingat Pengembalian Buku — {$schoolName}*\n\n"
            . "Yth. {$borrowerName},\n"
            . "• Judul Buku : *{$bookTitle}*\n"
            . "• Jatuh Tempo : {$dueDate}{$daysText}{$fineText}\n\n"
            . 'Mohon segera mengembalikan buku ke perpustakaan sekolah. Terima kasih.';

        return $this->sendText($to, $message);
    }
}
