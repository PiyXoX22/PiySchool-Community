<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Queued job responsible for sending WhatsApp messages asynchronously.
 *
 * Offloading WhatsApp delivery to a background queue prevents slow external
 * HTTP requests from blocking the user's web request and provides automatic retries.
 */
class SendWhatsAppMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of times the job may be attempted before failing permanently.
     */
    public int $tries = 3;

    /**
     * Number of seconds to wait before retrying the job after each failure (15s, 60s, 180s).
     *
     * @var array<int, int>
     */
    public array $backoff = [15, 60, 180];

    /**
     * Create a new WhatsApp message job instance.
     *
     * @param string $to      Recipient phone number or WhatsApp identifier.
     * @param string $message Text body of the WhatsApp message to send.
     * @param array  $options Optional extra delivery parameters (e.g., attachments or metadata).
     */
    public function __construct(
        public string $to,
        public string $message,
        public array $options = []
    ) {}

    /**
     * Execute the queued job using the injected WhatsApp service.
     *
     * @param WhatsAppService $service Service handling WhatsApp gateway integration and safety checks.
     * @return void
     */
    public function handle(WhatsAppService $service): void
    {
        // Skip sending silently if the WhatsApp gateway has not been configured yet.
        if (!$service->isConfigured()) {
            return;
        }

        // Attempt delivery with built-in safety guards (rate limiting, formatting, error catching).
        $success = $service->sendDirectlyWithSafety($this->to, $this->message, $this->options);

        // Log a warning for troubleshooting if the gateway rejected or failed to deliver the message.
        if (!$success) {
            Log::warning("SendWhatsAppMessageJob: Gagal mengirim pesan ke {$this->to}.");
        }
    }
}
