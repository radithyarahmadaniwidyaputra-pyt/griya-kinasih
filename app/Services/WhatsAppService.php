<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Format nomor HP Indonesia/internasional ke format WhatsApp ID (e.g. 6281234567890@c.us).
     */
    public static function formatChatId(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Jika sudah mengandung @c.us
        if (str_contains($phone, '@c.us')) {
            return trim($phone);
        }

        // Ambil hanya digit angka
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        // Jika diawali 0, ubah ke 62
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62' . substr($cleaned, 1);
        }

        // Jika diawali 8 (misal 812xxxx), tambahkan 62 di depan
        if (str_starts_with($cleaned, '8')) {
            $cleaned = '62' . $cleaned;
        }

        // Minimal panjang nomor telepon valid
        if (strlen($cleaned) < 9) {
            return null;
        }

        return $cleaned . '@c.us';
    }

    /**
     * Normalisasi nomor WhatsApp Indonesia ke format tampilan (08...) dan Chat ID (628...@c.us).
     */
    public static function normalizeIndonesianPhone(?string $phone): ?array
    {
        if ($phone === null) {
            return null;
        }

        $stripped = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone));
        if ($stripped === '' || $stripped === null) {
            return null;
        }

        if (!preg_match('/^(?:\+?62|0)(8[0-9]{8,11})$/', $stripped, $matches)) {
            return null;
        }

        $core = $matches[1];

        return [
            'display' => '0' . $core,
            'international' => '62' . $core,
            'chat_id' => '62' . $core . '@c.us',
        ];
    }

    /**
     * Ubah sender/chat ID WhatsApp (628...@c.us, 628...@s.whatsapp.net, atau 08...) menjadi digit kanonik 62...
     */
    public static function normalizeChatIdToDigits(?string $chatId): ?string
    {
        if (empty($chatId)) {
            return null;
        }

        $localPart = explode('@', trim($chatId))[0];
        $localPart = explode(':', $localPart)[0];
        $digits = preg_replace('/[^0-9]/', '', $localPart);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    /**
     * Ambil nomor WhatsApp bot OpenWA dalam format digit internasional (628...).
     */
    public static function getBotNumber(): string
    {
        $raw = Setting::get('openwa_bot_number');
        if (empty($raw)) {
            $raw = config('services.openwa.bot_number');
        }
        if (empty($raw)) {
            $raw = Setting::get('contact_phone');
        }
        if (empty($raw)) {
            $raw = '6287869222283';
        }

        return self::normalizeChatIdToDigits((string) $raw) ?? '6287869222283';
    }

    /**
     * Susun teks pesan verifikasi WhatsApp sesuai desain Griya Kinasih.
     */
    public static function buildVerificationMessage(string $displayPhone, string $token): string
    {
        return "Halo Griya Kinasih, saya ingin melakukan verifikasi nomor WhatsApp untuk akun Griya Kinasih saya.\n\n"
            . "Nomor WhatsApp: {$displayPhone}\n\n"
            . "Kode verifikasi: {$token}";
    }

    /**
     * Susun tautan wa.me untuk membuka WhatsApp dengan pesan verifikasi terisi.
     */
    public static function buildVerificationUrl(string $displayPhone, string $token): string
    {
        $botNumber = self::getBotNumber();
        $message = self::buildVerificationMessage($displayPhone, $token);

        return "https://wa.me/{$botNumber}?text=" . rawurlencode($message);
    }

    /**
     * Ambil pesan masuk terbaru dari chat tertentu melalui REST API OpenWA sebagai fallback polling.
     */
    public static function fetchIncomingMessagesForChat(string $chatId): array
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return [
                'reachable' => false,
                'messages' => [],
                'error' => 'Integrasi WhatsApp dinonaktifkan di pengaturan sistem.',
            ];
        }

        $baseUrl = rtrim((string) Setting::get('openwa_url', config('services.openwa.url', 'http://localhost:8080')), '/');
        $apiKey = Setting::get('openwa_api_key', config('services.openwa.key'));

        try {
            $client = Http::timeout(3)->acceptJson();
            if (!empty($apiKey)) {
                $client = $client->withHeaders([
                    'X-API-Key' => $apiKey,
                    'api_key' => $apiKey,
                ]);
            }

            $response = $client->post("{$baseUrl}/getAllMessagesInChat", [
                'args' => [
                    'chatId' => $chatId,
                    'includeMe' => false,
                    'includeNotifications' => false,
                ],
            ]);

            if ($response->status() === 404) {
                $response = $client->get("{$baseUrl}/api/messages", [
                    'chatId' => $chatId,
                    'limit' => 15,
                ]);
            }

            if ($response->status() === 404) {
                $response = $client->post("{$baseUrl}/loadAndGetAllMessagesInChat", [
                    'args' => [
                        'chatId' => $chatId,
                        'includeMe' => false,
                    ],
                ]);
            }

            if (!$response->successful()) {
                return [
                    'reachable' => true,
                    'messages' => [],
                    'error' => 'Status HTTP OpenWA: ' . $response->status(),
                ];
            }

            $body = $response->json();
            $rawList = [];
            if (is_array($body)) {
                if (isset($body['response']) && is_array($body['response'])) {
                    $rawList = $body['response'];
                } elseif (isset($body['data']) && is_array($body['data'])) {
                    $rawList = $body['data'];
                } elseif (isset($body['messages']) && is_array($body['messages'])) {
                    $rawList = $body['messages'];
                } elseif (array_is_list($body)) {
                    $rawList = $body;
                }
            }

            $messages = [];
            foreach ($rawList as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (!empty($item['fromMe'])) {
                    continue;
                }
                $text = $item['body'] ?? $item['content'] ?? $item['text'] ?? $item['message'] ?? null;
                if (!is_string($text) || trim($text) === '') {
                    continue;
                }
                $from = $item['from'] ?? ($item['sender']['id'] ?? ($item['chatId'] ?? $chatId));
                $ts = $item['timestamp'] ?? $item['t'] ?? null;
                $messages[] = [
                    'from' => (string) $from,
                    'body' => $text,
                    'timestamp' => is_numeric($ts) ? (int) $ts : null,
                ];
            }

            return [
                'reachable' => true,
                'messages' => $messages,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'reachable' => false,
                'messages' => [],
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Mengirimkan pesan teks melalui REST API OpenWA.
     */
    public static function sendMessage(?string $phone, string $message): array
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return ['success' => false, 'error' => 'Integrasi WhatsApp dinonaktifkan di pengaturan sistem.'];
        }

        $chatId = self::formatChatId($phone);
        if (!$chatId) {
            return ['success' => false, 'error' => 'Format nomor telepon tidak valid. Gunakan format misal 081234567890.'];
        }

        $baseUrl = rtrim(Setting::get('openwa_url', config('services.openwa.url', 'http://localhost:8080')), '/');
        $apiKey = Setting::get('openwa_api_key', config('services.openwa.key'));

        try {
            $client = Http::timeout(5)->acceptJson();

            if (!empty($apiKey)) {
                $client = $client->withHeaders([
                    'X-API-Key' => $apiKey,
                    'api_key' => $apiKey,
                ]);
            }

            $payload = [
                'to' => $chatId,
                'content' => $message,
                'args' => [
                    'to' => $chatId,
                    'content' => $message,
                ],
            ];

            // Coba endpoint modern /api/messages/sendText terlebih dahulu
            $response = $client->post("{$baseUrl}/api/messages/sendText", $payload);

            if ($response->status() === 404) {
                $response = $client->post("{$baseUrl}/sendText", $payload);
            }

            $body = $response->json();

            // Jika Open WA mengembalikan pesan error di body
            if (isset($body['error'])) {
                Log::warning("OpenWA pesan ditolak: " . json_encode($body));
                return ['success' => false, 'error' => $body['error'], 'response' => $body];
            }

            if ($response->successful()) {
                Log::info("WhatsApp berhasil terkirim ke {$chatId} via OpenWA.");
                return ['success' => true, 'response' => $body];
            }

            $errMsg = $body['message'] ?? ("Status HTTP " . $response->status());
            Log::warning("OpenWA gagal mengirim pesan ke {$chatId}. Status: {$response->status()} Body: {$response->body()}");
            return ['success' => false, 'error' => $errMsg, 'response' => $body];
        } catch (\Throwable $e) {
            Log::warning("Koneksi OpenWA gagal ke {$baseUrl}: " . $e->getMessage());
            return ['success' => false, 'error' => 'Koneksi ke server Open WA gagal: ' . $e->getMessage()];
        }
    }

    /**
     * Cek status koneksi host Open WA.
     */
    public static function checkStatus(): array
    {
        $baseUrl = rtrim(Setting::get('openwa_url', config('services.openwa.url', 'http://localhost:8080')), '/');
        $apiKey = Setting::get('openwa_api_key', config('services.openwa.key'));

        try {
            $client = Http::timeout(4)->acceptJson();
            if (!empty($apiKey)) {
                $client = $client->withHeaders([
                    'X-API-Key' => $apiKey,
                    'api_key' => $apiKey,
                ]);
            }

            $response = $client->get("{$baseUrl}/health");

            if ($response->successful()) {
                $data = $response->json();
                $session = $data['session'] ?? [];
                $state = $session['state'] ?? ($data['status'] ?? 'unknown');
                $isReady = ($session['ready'] ?? false) || $state === 'READY' || ($data['connected'] ?? false);

                return [
                    'connected' => (bool) $isReady,
                    'server_reachable' => true,
                    'status' => $state,
                    'details' => [
                        'version' => $data['version'] ?? null,
                        'session_state' => $state,
                        'ready' => (bool) ($session['ready'] ?? false),
                        'qr_needed' => !empty($data['qr']),
                    ],
                ];
            }

            return [
                'connected' => false,
                'server_reachable' => true,
                'status_code' => $response->status(),
                'response' => $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'connected' => false,
                'server_reachable' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
