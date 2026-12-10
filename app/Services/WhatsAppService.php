<?php

namespace App\Services;

use App\Models\CounselingSchedule;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    /**
     * Build the official counseling schedule reminder message.
     */
    public function buildReminderMessage(CounselingSchedule $schedule): string
    {
        return implode("\n", [
            "Selamat pagi, {$schedule->name}.",
            '',
            'Menginformasikan bahwa jadwal sesi konseling kamu telah ditetapkan dengan detail berikut:',
            '',
            "• Hari/Tanggal: {$schedule->formattedDayDate()}",
            "• Waktu: {$schedule->formattedTimeRange()} WIB",
            "• Tempat: {$schedule->location}",
            "• Konselor: {$schedule->counselor_name}",
            '',
            '*Catatan:*',
            'Wajib lapor kepada Piket Pawas yang bertugas bahwa akan ke Bimbingan Konseling. Silahkan hadir 5–10 menit sebelum jadwal dimulai.',
            '',
            'Terima kasih.',
        ]);
    }

    /**
     * Build a click-to-chat WhatsApp URL pre-filled with the reminder message.
     */
    public function buildClickToChatUrl(CounselingSchedule $schedule): string
    {
        $targetPhone = CounselingSchedule::normalizeWhatsappNumber($schedule->phone_number);
        $message = $this->buildReminderMessage($schedule);

        if ($targetPhone === '') {
            return 'https://wa.me/?text=' . rawurlencode($message);
        }

        return 'https://wa.me/' . $targetPhone . '?text=' . rawurlencode($message);
    }

    /**
     * Check whether the active driver is the local WhatsApp Web (Baileys) bridge.
     */
    public function isLocalDriver(): bool
    {
        return strtolower(trim((string) config('services.whatsapp.driver', 'local'))) === 'local';
    }

    /**
     * Check whether automatic HTTP gateway credentials are configured.
     */
    public function isGatewayConfigured(): bool
    {
        $driver = strtolower(trim((string) config('services.whatsapp.driver', 'local')));
        $endpoint = trim((string) config('services.whatsapp.endpoint', ''));
        $token = trim((string) config('services.whatsapp.token', ''));

        if ($endpoint === '') {
            return false;
        }

        if (! in_array($driver, ['waha', 'local'], true) && $token === '') {
            return false;
        }

        return true;
    }

    /**
     * Fetch live connection and QR code state from the local Baileys bridge.
     *
     * @return array{
     *     reachable: bool,
     *     status: string,
     *     connected: bool,
     *     qrDataUrl: ?string,
     *     phone: ?string,
     *     name: ?string,
     *     expectedSenderDisplay: string,
     *     senderMismatch: bool,
     *     lastError: ?string
     * }
     */
    public function getLocalGatewayStatus(): array
    {
        $endpoint = rtrim(trim((string) config('services.whatsapp.endpoint', 'http://127.0.0.1:3001')), '/');
        $token = trim((string) config('services.whatsapp.token', ''));
        $senderDisplay = (string) config('services.whatsapp.sender', '085710044423');

        $fallback = [
            'reachable' => false,
            'status' => 'offline',
            'connected' => false,
            'qrDataUrl' => null,
            'phone' => null,
            'name' => null,
            'expectedSenderDisplay' => $senderDisplay,
            'senderMismatch' => false,
            'lastError' => 'Layanan WhatsApp Web lokal belum berjalan di ' . $endpoint . '.',
        ];

        if ($endpoint === '') {
            return $fallback;
        }

        try {
            $headers = $token !== '' ? ['X-Local-Secret' => $token] : [];
            $response = Http::timeout(3)
                ->withHeaders($headers)
                ->get("{$endpoint}/status");

            if (! $response->successful()) {
                return [
                    ...$fallback,
                    'lastError' => 'Gateway lokal mengembalikan HTTP ' . $response->status() . '.',
                ];
            }

            $data = $response->json();
            if (! is_array($data)) {
                return $fallback;
            }

            return [
                'reachable' => true,
                'status' => (string) ($data['status'] ?? 'disconnected'),
                'connected' => (bool) ($data['connected'] ?? false),
                'qrDataUrl' => is_string($data['qrDataUrl'] ?? null) ? $data['qrDataUrl'] : null,
                'phone' => is_string($data['phone'] ?? null) ? $data['phone'] : null,
                'name' => is_string($data['name'] ?? null) ? $data['name'] : null,
                'expectedSenderDisplay' => (string) ($data['expectedSenderDisplay'] ?? $senderDisplay),
                'senderMismatch' => (bool) ($data['senderMismatch'] ?? false),
                'lastError' => is_string($data['lastError'] ?? null) ? $data['lastError'] : null,
            ];
        } catch (Throwable $exception) {
            return $fallback;
        }
    }

    /**
     * Disconnect and reset the local Baileys session so a fresh QR can be scanned.
     */
    public function disconnectLocalGateway(): bool
    {
        $endpoint = rtrim(trim((string) config('services.whatsapp.endpoint', 'http://127.0.0.1:3001')), '/');
        $token = trim((string) config('services.whatsapp.token', ''));

        if ($endpoint === '') {
            return false;
        }

        try {
            $headers = $token !== '' ? ['X-Local-Secret' => $token] : [];
            $response = Http::timeout(5)
                ->withHeaders($headers)
                ->post("{$endpoint}/logout");

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Send a one-way counseling schedule reminder at most once per schedule.
     *
     * @return array{ok: bool, status: string, message: string, whatsapp_url: string}
     */
    public function sendScheduleReminder(CounselingSchedule $schedule): array
    {
        if ($schedule->whatsapp_status === 'sent' && $schedule->whatsapp_sent_at !== null) {
            return [
                'ok' => false,
                'status' => 'sent',
                'message' => 'Pengingat WhatsApp untuk jadwal ini sudah terkirim 1 kali dan tidak dapat dikirim ulang.',
                'whatsapp_url' => $this->buildClickToChatUrl($schedule),
            ];
        }

        $targets = $schedule->recipientPhoneTargets();
        $senderNumber = trim((string) config('services.whatsapp.sender', '085710044423'));
        $fallbackUrl = $this->buildClickToChatUrl($schedule);

        if ($targets === []) {
            $reason = 'Nomor telepon tujuan belum diisi atau tidak valid.';
            $this->markFailed($schedule, $reason);

            return [
                'ok' => false,
                'status' => 'failed',
                'message' => $reason,
                'whatsapp_url' => $fallbackUrl,
            ];
        }

        if (! $this->isGatewayConfigured()) {
            $reason = 'Token API WhatsApp Gateway (WHATSAPP_API_TOKEN) pada file .env belum diisi. Isi token & endpoint Gateway agar pengiriman otomatis dari ' . $senderNumber . ' berjalan.';
            $this->markFailed($schedule, $reason);

            return [
                'ok' => false,
                'status' => 'failed',
                'message' => $reason,
                'whatsapp_url' => $fallbackUrl,
            ];
        }

        $driver = strtolower(trim((string) config('services.whatsapp.driver', 'local')));
        $endpoint = trim((string) config('services.whatsapp.endpoint', ''));
        $token = trim((string) config('services.whatsapp.token', ''));
        $session = trim((string) config('services.whatsapp.session', 'default'));
        $timeout = max(5, (int) config('services.whatsapp.timeout', 15));
        $message = $this->buildReminderMessage($schedule);

        $sentTargets = [];
        $failedReasons = [];

        foreach ($targets as $target) {
            $targetPhone = $target['normalized'];

            try {
                $response = $this->dispatchGatewayRequest(
                    $driver,
                    $endpoint,
                    $token,
                    $senderNumber,
                    $session,
                    $targetPhone,
                    $message,
                    $timeout
                );

                $errorMessage = $this->extractFailureReason($driver, $response);
                if ($errorMessage !== null) {
                    $failedReasons[] = "{$target['label']} ({$target['raw']}): {$errorMessage}";
                    Log::warning('WhatsApp schedule reminder failed', [
                        'schedule_id' => $schedule->id,
                        'recipient_role' => $target['label'],
                        'driver' => $driver,
                        'target' => $targetPhone,
                        'error' => $errorMessage,
                    ]);
                    continue;
                }

                $sentTargets[] = $target['raw'];
                Log::info('WhatsApp schedule reminder sent', [
                    'schedule_id' => $schedule->id,
                    'recipient_role' => $target['label'],
                    'driver' => $driver,
                    'sender' => $senderNumber,
                    'target' => $targetPhone,
                ]);
            } catch (Throwable $exception) {
                $isLocal = $driver === 'local';
                $reason = $isLocal
                    ? 'Layanan WhatsApp Web lokal belum aktif di ' . $endpoint . '. Pastikan server WhatsApp lokal berjalan dan QR Code sudah dipindai.'
                    : 'Koneksi ke WhatsApp Gateway gagal: ' . $exception->getMessage();
                $failedReasons[] = "{$target['label']} ({$target['raw']}): {$reason}";
                Log::warning('WhatsApp schedule reminder exception', [
                    'schedule_id' => $schedule->id,
                    'recipient_role' => $target['label'],
                    'driver' => $driver,
                    'target' => $targetPhone,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($failedReasons !== []) {
            $combinedError = implode(' | ', $failedReasons);
            $this->markFailed($schedule, $combinedError);

            return [
                'ok' => false,
                'status' => 'failed',
                'message' => $combinedError,
                'whatsapp_url' => $fallbackUrl,
            ];
        }

        $schedule->update([
            'whatsapp_status' => 'sent',
            'whatsapp_sent_at' => now(),
            'whatsapp_error' => null,
        ]);

        $recipientList = implode(' & ', $sentTargets);

        return [
            'ok' => true,
            'status' => 'sent',
            'message' => "Pesan pengingat WhatsApp Unit BK berhasil dikirim 1 kali dari {$senderNumber} ke {$recipientList}.",
            'whatsapp_url' => $fallbackUrl,
        ];
    }

    private function dispatchGatewayRequest(
        string $driver,
        string $endpoint,
        string $token,
        string $sender,
        string $session,
        string $targetPhone,
        string $message,
        int $timeout
    ): Response {
        if ($driver === 'local') {
            $sendUrl = rtrim($endpoint, '/') . '/send';
            $headers = $token !== '' ? ['X-Local-Secret' => $token] : [];

            return Http::timeout($timeout)
                ->withHeaders($headers)
                ->post($sendUrl, [
                    'target' => $targetPhone,
                    'message' => $message,
                ]);
        }

        if ($driver === 'fonnte') {
            return Http::timeout($timeout)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post($endpoint, [
                    'target' => $targetPhone,
                    'message' => $message,
                    'countryCode' => '62',
                ]);
        }

        if ($driver === 'wablas') {
            return Http::timeout($timeout)
                ->withHeaders(['Authorization' => $token])
                ->post($endpoint, [
                    'phone' => $targetPhone,
                    'message' => $message,
                ]);
        }

        if ($driver === 'waha') {
            $headers = $token !== '' ? ['X-Api-Key' => $token] : [];

            return Http::timeout($timeout)
                ->withHeaders($headers)
                ->post($endpoint, [
                    'session' => $session,
                    'chatId' => "{$targetPhone}@c.us",
                    'text' => $message,
                ]);
        }

        return Http::timeout($timeout)
            ->withToken($token)
            ->post($endpoint, [
                'sender' => CounselingSchedule::normalizeWhatsappNumber($sender) ?: $sender,
                'target' => $targetPhone,
                'phone' => $targetPhone,
                'message' => $message,
            ]);
    }

    private function extractFailureReason(string $driver, Response $response): ?string
    {
        $payload = $response->json();

        if (! $response->successful()) {
            $detail = is_array($payload)
                ? (string) ($payload['reason'] ?? $payload['message'] ?? $payload['error'] ?? '')
                : '';

            return 'Gateway WhatsApp mengembalikan HTTP ' . $response->status()
                . ($detail !== '' ? ": {$detail}" : '.');
        }

        if (is_array($payload) && array_key_exists('status', $payload) && $payload['status'] === false) {
            return (string) ($payload['reason'] ?? $payload['message'] ?? 'Pengiriman ditolak oleh WhatsApp Gateway.');
        }

        return null;
    }

    private function markFailed(CounselingSchedule $schedule, string $reason): void
    {
        $schedule->update([
            'whatsapp_status' => 'failed',
            'whatsapp_error' => mb_substr(trim($reason), 0, 500),
        ]);
    }
}
