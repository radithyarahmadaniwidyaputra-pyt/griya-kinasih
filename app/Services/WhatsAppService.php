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
