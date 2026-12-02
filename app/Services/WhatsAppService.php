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

        // Jika sudah mengandung @c.us atau @lid
        if (str_contains($phone, '@c.us') || str_contains($phone, '@lid')) {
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
     * Buat HTTP client standar ke server OpenWA dengan header API Key.
     */
    private static function openwaClient(int $timeout = 3): array
    {
        $baseUrl = rtrim((string) Setting::get('openwa_url', config('services.openwa.url', 'http://localhost:8080')), '/');
        $apiKey = Setting::get('openwa_api_key', config('services.openwa.key'));

        $client = Http::connectTimeout(1)->timeout($timeout)->acceptJson();
        if (!empty($apiKey)) {
            $client = $client->withHeaders([
                'X-API-Key' => $apiKey,
                'api_key' => $apiKey,
            ]);
        }

        return [$client, $baseUrl];
    }

    /**
     * Ambil nomor WhatsApp host yang sedang terhubung langsung dari OpenWA (/api/session/getHostNumber).
     */
    public static function fetchConnectedHostNumber(): ?string
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return null;
        }

        try {
            [$client, $baseUrl] = self::openwaClient(2);
            $response = $client->get("{$baseUrl}/api/session/getHostNumber");

            if ($response->successful()) {
                $body = $response->json();
                $raw = is_array($body) ? ($body['data'] ?? $body['response'] ?? null) : null;
                if (is_string($raw) && !str_starts_with($raw, 'ERROR:')) {
                    return self::normalizeChatIdToDigits($raw);
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke setting lokal bila OpenWA tidak terjangkau
        }

        return null;
    }

    /**
     * Periksa status nomor di WhatsApp & dapatkan ID kanonik (@lid / @c.us) dari OpenWA v5.
     */
    public static function checkNumberStatus(string $chatId): ?array
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return null;
        }

        try {
            [$client, $baseUrl] = self::openwaClient(3);
            $response = $client->get("{$baseUrl}/api/contacts/checkNumberStatus", [
                'contactId' => $chatId,
            ]);

            if ($response->successful()) {
                $body = $response->json();
                $data = is_array($body) ? ($body['data'] ?? $body['response'] ?? null) : null;
                if (is_array($data)) {
                    return [
                        'id' => isset($data['id']) && is_string($data['id']) ? $data['id'] : null,
                        'number_exists' => isset($data['numberExists']) ? (bool) $data['numberExists'] : null,
                        'can_receive_message' => isset($data['canReceiveMessage']) ? (bool) $data['canReceiveMessage'] : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * Resolve ID @lid untuk sebuah Chat ID 628...@c.us melalui OpenWA checkNumberStatus.
     */
    public static function resolveLidForChatId(string $chatId): ?string
    {
        $info = self::checkNumberStatus($chatId);
        if (!$info || empty($info['id'])) {
            return null;
        }

        return str_ends_with($info['id'], '@lid') ? $info['id'] : null;
    }

    /**
     * Ambil nomor WhatsApp bot OpenWA dalam format digit internasional (628...).
     */
    public static function getBotNumber(): string
    {
        $raw = Setting::get('openwa_bot_number');
        if (empty($raw)) {
            $raw = self::fetchConnectedHostNumber();
        }
        if (empty($raw)) {
            $raw = config('services.openwa.bot_number');
        }
        if (empty($raw)) {
            $raw = Setting::get('contact_phone');
        }
        if (empty($raw)) {
            $raw = '6285133230617';
        }

        return self::normalizeChatIdToDigits((string) $raw) ?? '6285133230617';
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
     * Mendukung OpenWA v5 (/api/messages/getAll + resolusi @lid) maupun OpenWA legacy (/getAllMessagesInChat).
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

        try {
            [$client, $baseUrl] = self::openwaClient(2);

            $rawList = [];
            $reachable = false;
            $lastError = null;
            $triedTargets = [];

            $tryFetch = function (string $targetChatId) use ($client, $baseUrl, &$reachable, &$lastError): array {
                $response = $client->get("{$baseUrl}/api/messages/getAll", [
                    'chatId' => $targetChatId,
                    'includeMe' => 'false',
                    'includeNotifications' => 'false',
                ]);

                if ($response->status() === 404) {
                    $response = $client->post("{$baseUrl}/getAllMessagesInChat", [
                        'args' => [
                            'chatId' => $targetChatId,
                            'includeMe' => false,
                            'includeNotifications' => false,
                        ],
                    ]);
                }

                if ($response->status() === 404) {
                    $response = $client->get("{$baseUrl}/api/messages", [
                        'chatId' => $targetChatId,
                        'limit' => 15,
                    ]);
                }

                $reachable = true;
                if (!$response->successful()) {
                    $lastError = 'Status HTTP OpenWA: ' . $response->status();
                    return [];
                }

                return self::extractMessageArray($response->json());
            };

            $triedTargets[] = $chatId;
            $rawList = $tryFetch($chatId);

            // Hanya resolve @lid jika server OpenWA benar-benar terjangkau dan chat @c.us belum mengembalikan pesan
            if (empty($rawList) && $reachable) {
                $resolvedLid = self::resolveLidForChatId($chatId);
                if ($resolvedLid !== null && !in_array($resolvedLid, $triedTargets, true)) {
                    $rawList = $tryFetch($resolvedLid);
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
                $from = $item['from'] ?? ($item['senderId'] ?? ($item['sender']['id'] ?? ($item['chatId'] ?? $chatId)));
                $ts = $item['timestamp'] ?? $item['t'] ?? null;
                $messages[] = [
                    'from' => (string) $from,
                    'sender_candidates' => array_values(array_filter([
                        is_string($item['from'] ?? null) ? $item['from'] : null,
                        is_string($item['senderId'] ?? null) ? $item['senderId'] : null,
                        is_string($item['sender']['id'] ?? null) ? $item['sender']['id'] : null,
                        is_string($item['chatId'] ?? null) ? $item['chatId'] : null,
                        is_string($item['author'] ?? null) ? $item['author'] : null,
                    ])),
                    'body' => $text,
                    'timestamp' => is_numeric($ts) ? (int) $ts : null,
                ];
            }

            return [
                'reachable' => $reachable,
                'messages' => $messages,
                'error' => empty($messages) ? $lastError : null,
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
     * Cari pesan masuk di seluruh chat pribadi terbaru yang mengandung token verifikasi tertentu.
     * Dipakai sebagai fallback ketika pengirim mengirim token dari nomor berbeda (mismatch)
     * dan OpenWA v5 CLI belum menembakkan webhook otomatis.
     */
    public static function findIncomingMessageByToken(string $token, int $cutoffTimestamp = 0): array
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return ['reachable' => false, 'messages' => [], 'error' => 'Integrasi WhatsApp dinonaktifkan.'];
        }

        try {
            [$client, $baseUrl] = self::openwaClient(3);

            $chatsResponse = $client->get("{$baseUrl}/api/chats/getAll", [
                'withNewMessagesOnly' => 'true',
            ]);

            $chats = $chatsResponse->successful() ? self::extractMessageArray($chatsResponse->json()) : [];
            if (empty($chats)) {
                $chatsResponse = $client->get("{$baseUrl}/api/chats/getAll");
                $chats = $chatsResponse->successful() ? self::extractMessageArray($chatsResponse->json()) : [];
            }

            if (!$chatsResponse->successful()) {
                return ['reachable' => true, 'messages' => [], 'error' => 'Status HTTP OpenWA: ' . $chatsResponse->status()];
            }

            $privateChats = [];
            foreach ($chats as $chat) {
                if (!is_array($chat)) {
                    continue;
                }
                $id = is_string($chat['id'] ?? null) ? $chat['id'] : '';
                if ($id === '' || str_ends_with($id, '@g.us') || !empty($chat['isGroup'])) {
                    continue;
                }
                $lastT = is_numeric($chat['t'] ?? null) ? (int) $chat['t'] : 0;
                if ($cutoffTimestamp > 0 && $lastT > 0 && $lastT < $cutoffTimestamp) {
                    continue;
                }
                $privateChats[] = ['id' => $id, 't' => $lastT];
            }

            usort($privateChats, fn ($a, $b) => $b['t'] <=> $a['t']);
            $privateChats = array_slice($privateChats, 0, 8);

            $matched = [];
            $tokenUpper = strtoupper($token);

            foreach ($privateChats as $c) {
                $msgRes = $client->get("{$baseUrl}/api/messages/getAll", [
                    'chatId' => $c['id'],
                    'includeMe' => 'false',
                    'includeNotifications' => 'false',
                ]);
                if (!$msgRes->successful()) {
                    continue;
                }

                $items = self::extractMessageArray($msgRes->json());
                foreach (array_reverse($items) as $item) {
                    if (!is_array($item) || !empty($item['fromMe'])) {
                        continue;
                    }
                    $text = $item['body'] ?? $item['content'] ?? $item['text'] ?? $item['message'] ?? null;
                    if (!is_string($text) || stripos($text, $tokenUpper) === false) {
                        continue;
                    }
                    $ts = $item['timestamp'] ?? $item['t'] ?? null;
                    if ($cutoffTimestamp > 0 && is_numeric($ts) && (int) $ts > 0 && (int) $ts < $cutoffTimestamp) {
                        continue;
                    }
                    $from = $item['from'] ?? ($item['senderId'] ?? ($item['sender']['id'] ?? ($item['chatId'] ?? $c['id'])));
                    $matched[] = [
                        'from' => (string) $from,
                        'sender_candidates' => array_values(array_unique(array_filter([
                            is_string($item['from'] ?? null) ? $item['from'] : null,
                            is_string($item['senderId'] ?? null) ? $item['senderId'] : null,
                            is_string($item['sender']['id'] ?? null) ? $item['sender']['id'] : null,
                            is_string($item['chatId'] ?? null) ? $item['chatId'] : null,
                            $c['id'],
                        ]))),
                        'body' => $text,
                        'timestamp' => is_numeric($ts) ? (int) $ts : null,
                    ];
                    break 2;
                }
            }

            return ['reachable' => true, 'messages' => $matched, 'error' => null];
        } catch (\Throwable $e) {
            return ['reachable' => false, 'messages' => [], 'error' => $e->getMessage()];
        }
    }

    private static function extractMessageArray(mixed $body): array
    {
        if (!is_array($body)) {
            return [];
        }
        if (isset($body['response']) && is_array($body['response'])) {
            return $body['response'];
        }
        if (isset($body['data']) && is_array($body['data'])) {
            return $body['data'];
        }
        if (isset($body['messages']) && is_array($body['messages'])) {
            return $body['messages'];
        }
        if (array_is_list($body)) {
            return $body;
        }

        return [];
    }

    /**
     * Periksa apakah pengiriman notifikasi WhatsApp aktif secara global dan untuk toggle kategori tertentu.
     */
    public static function isNotificationEnabled(?string $settingKey = null): bool
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return false;
        }

        if ($settingKey !== null && $settingKey !== '') {
            $toggle = Setting::get($settingKey, 'true');
            if (filter_var($toggle, FILTER_VALIDATE_BOOLEAN) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ambil status seluruh toggle notifikasi WhatsApp (OpenWA) dari tabel settings.
     *
     * @return array<string, bool>
     */
    public static function getNotificationToggles(): array
    {
        $openwaEnabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));

        return [
            'openwa_enabled' => filter_var($openwaEnabled, FILTER_VALIDATE_BOOLEAN),
            'notify_payment' => filter_var(Setting::get('notify_payment', 'true'), FILTER_VALIDATE_BOOLEAN),
            'notify_bill' => filter_var(Setting::get('notify_bill', 'true'), FILTER_VALIDATE_BOOLEAN),
            'notify_rental_expiry' => filter_var(Setting::get('notify_rental_expiry', 'true'), FILTER_VALIDATE_BOOLEAN),
            'notify_waiting_list' => filter_var(Setting::get('notify_waiting_list', 'true'), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * Mengirimkan pesan teks melalui REST API OpenWA.
     */
    public static function sendMessage(?string $phone, string $message, ?string $settingKey = null): array
    {
        if (!self::isNotificationEnabled($settingKey)) {
            $err = $settingKey
                ? "Notifikasi WhatsApp ({$settingKey}) dinonaktifkan di pengaturan sistem."
                : 'Integrasi WhatsApp dinonaktifkan di pengaturan sistem.';

            return ['success' => false, 'skipped' => true, 'error' => $err];
        }

        $chatId = self::formatChatId($phone);
        if (!$chatId) {
            return ['success' => false, 'error' => 'Format nomor telepon tidak valid. Gunakan format misal 081234567890.'];
        }

        try {
            [$client, $baseUrl] = self::openwaClient(5);

            $postText = function (string $targetChatId) use ($client, $baseUrl, $message) {
                $response = $client->post("{$baseUrl}/api/messages/sendText", [
                    'to' => $targetChatId,
                    'content' => $message,
                ]);

                if ($response->status() === 404) {
                    $response = $client->post("{$baseUrl}/sendText", [
                        'to' => $targetChatId,
                        'content' => $message,
                        'args' => [
                            'to' => $targetChatId,
                            'content' => $message,
                        ],
                    ]);
                }

                return $response;
            };

            $hasErrorBody = function ($response, $body): bool {
                if (!$response->successful()) {
                    return true;
                }
                if (isset($body['error'])) {
                    return true;
                }
                if (isset($body['data']) && is_string($body['data']) && str_starts_with($body['data'], 'ERROR:')) {
                    return true;
                }

                return false;
            };

            $response = $postText($chatId);
            $body = $response->json();

            if ($hasErrorBody($response, $body) && !str_ends_with($chatId, '@lid')) {
                $resolvedLid = self::resolveLidForChatId($chatId);
                if ($resolvedLid !== null) {
                    $chatId = $resolvedLid;
                    $response = $postText($chatId);
                    $body = $response->json();
                }
            }

            // Jika OpenWA mengembalikan error di body atau string ERROR: di data
            if (isset($body['error'])) {
                Log::warning("OpenWA pesan ditolak: " . json_encode($body));
                return ['success' => false, 'error' => is_string($body['error']) ? $body['error'] : json_encode($body['error']), 'response' => $body];
            }

            if (isset($body['data']) && is_string($body['data']) && str_starts_with($body['data'], 'ERROR:')) {
                Log::warning("OpenWA mengembalikan error pada data: " . $body['data']);
                return ['success' => false, 'error' => $body['data'], 'response' => $body];
            }

            if ($response->successful()) {
                Log::info("WhatsApp berhasil terkirim ke {$chatId} via OpenWA.");
                return ['success' => true, 'response' => $body];
            }

            $errMsg = $body['message'] ?? ("Status HTTP " . $response->status());
            Log::warning("OpenWA gagal mengirim pesan ke {$chatId}. Status: {$response->status()} Body: {$response->body()}");
            return ['success' => false, 'error' => $errMsg, 'response' => $body];
        } catch (\Throwable $e) {
            Log::warning("Koneksi OpenWA gagal: " . $e->getMessage());
            return ['success' => false, 'error' => 'Koneksi ke server Open WA gagal: ' . $e->getMessage()];
        }
    }

    /**
     * Cek status koneksi host Open WA.
     */
    public static function checkStatus(): array
    {
        try {
            [$client, $baseUrl] = self::openwaClient(4);
            $response = $client->get("{$baseUrl}/health");

            if ($response->successful()) {
                $data = $response->json();
                $session = $data['session'] ?? [];
                $state = $session['state'] ?? ($data['status'] ?? 'unknown');
                $isReady = ($session['ready'] ?? false) || $state === 'READY' || ($data['connected'] ?? false);
                $hostNumber = $isReady ? self::fetchConnectedHostNumber() : null;

                return [
                    'connected' => (bool) $isReady,
                    'server_reachable' => true,
                    'status' => $state,
                    'details' => [
                        'version' => $data['version'] ?? null,
                        'session_state' => $state,
                        'ready' => (bool) ($session['ready'] ?? false),
                        'qr_needed' => !empty($data['qr']),
                        'bot_number' => $hostNumber,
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
