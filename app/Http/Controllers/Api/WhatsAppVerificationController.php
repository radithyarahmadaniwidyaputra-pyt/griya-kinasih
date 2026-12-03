<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\UserResource;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\WhatsappVerification;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsAppVerificationController extends Controller
{
    private const MISMATCH_REASON = 'Nomor pengirim atau token tidak cocok. Periksa nomor dan kirim ulang pesan verifikasi.';
    private const EXPIRED_REASON = 'Token verifikasi sudah kedaluwarsa atau sudah digunakan. Silakan kirim ulang pesan verifikasi.';

    public function start(Request $request): JsonResponse
    {
        $trimmedName = null;
        if ($request->has('name')) {
            $rawName = $request->input('name');
            $trimmedName = is_string($rawName) ? trim($rawName) : '';
            if (mb_strlen($trimmedName) < 2 || mb_strlen($trimmedName) > 255) {
                return ApiResponse::error(
                    'Nama lengkap wajib diisi minimal 2 karakter.',
                    ['name' => ['Nama lengkap wajib diisi minimal 2 karakter.']],
                    422
                );
            }
        }

        $rawPhone = $request->input('phone_number');
        if (!is_string($rawPhone) || trim($rawPhone) === '') {
            return ApiResponse::error(
                'Nomor WhatsApp wajib diisi.',
                ['phone_number' => ['Nomor WhatsApp wajib diisi.']],
                422
            );
        }

        $normalized = WhatsAppService::normalizeIndonesianPhone($rawPhone);
        if (!$normalized) {
            return ApiResponse::error(
                'Format nomor tidak valid. Gunakan 08 diikuti 8-11 digit.',
                ['phone_number' => ['Format nomor tidak valid. Gunakan 08 diikuti 8-11 digit.']],
                422
            );
        }

        $botNumber = WhatsAppService::getBotNumber();
        if ($normalized['international'] === $botNumber) {
            return ApiResponse::error(
                'Nomor ini adalah nomor bot WhatsApp Griya Kinasih. Gunakan nomor WhatsApp pribadi Anda.',
                ['phone_number' => ['Nomor ini adalah nomor bot WhatsApp Griya Kinasih. Gunakan nomor WhatsApp pribadi Anda.']],
                422
            );
        }

        $numberStatus = WhatsAppService::checkNumberStatus($normalized['chat_id']);
        if ($numberStatus !== null && $numberStatus['number_exists'] === false) {
            return ApiResponse::error(
                'Nomor tersebut tidak terdaftar di WhatsApp. Periksa kembali nomor Anda.',
                ['phone_number' => ['Nomor tersebut tidak terdaftar di WhatsApp. Periksa kembali nomor Anda.']],
                422
            );
        }

        $user = $request->user();
        if ($trimmedName !== null && $trimmedName !== $user->name) {
            $user->update(['name' => $trimmedName]);
        }

        // Batalkan sesi pending sebelumnya milik user agar satu user hanya memiliki 1 sesi aktif
        WhatsappVerification::where('user_id', $user->id)
            ->where('status', 'pending')
            ->update(['status' => 'superseded']);

        $token = $this->generateUniqueToken();
        $verification = WhatsappVerification::create([
            'user_id' => $user->id,
            'phone_number' => $normalized['display'],
            'chat_id' => $normalized['chat_id'],
            'token' => $token,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(15),
        ]);

        return ApiResponse::success(
            'Sesi verifikasi WhatsApp berhasil dibuat.',
            array_merge($this->formatVerificationPayload($verification), [
                'user' => new UserResource($user->fresh()),
                'openwa_status' => WhatsAppService::checkStatus(),
            ])
        );
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user()->fresh();
        $verification = WhatsappVerification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->first();

        if ($verification && $verification->status === 'pending' && $verification->isExpired()) {
            $verification->update([
                'status' => 'expired',
                'failure_code' => 'expired',
                'failure_reason' => 'Token verifikasi sudah kedaluwarsa. Silakan kirim ulang pesan verifikasi.',
            ]);
            $verification->refresh();
        }

        return ApiResponse::success('Status verifikasi WhatsApp berhasil diambil.', [
            'user' => new UserResource($user),
            'is_whatsapp_verified' => $user->isWhatsappVerified(),
            'verification' => $verification ? $this->formatVerificationPayload($verification) : null,
            'openwa_status' => WhatsAppService::checkStatus(),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $user = $request->user();
        $verificationId = $request->input('verification_id');

        $query = WhatsappVerification::where('user_id', $user->id)
            ->where('status', 'pending');

        if (is_string($verificationId) && $verificationId !== '') {
            $query->where('id', $verificationId);
        }

        $cancelled = $query->update(['status' => 'superseded']);

        return ApiResponse::success('Sesi verifikasi pending dibatalkan.', [
            'cancelled' => $cancelled,
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $user = $request->user();
        $verificationId = $request->input('verification_id');

        $query = WhatsappVerification::where('user_id', $user->id)->orderByDesc('created_at');
        if (is_string($verificationId) && $verificationId !== '') {
            $query->where('id', $verificationId);
        }
        $verification = $query->first();

        if (!$verification) {
            if ($user->isWhatsappVerified()) {
                return ApiResponse::success('Nomor WhatsApp sudah terverifikasi.', [
                    'status' => 'verified',
                    'raw_status' => 'verified',
                    'message_received' => true,
                    'hint_message' => 'Nomor WhatsApp Anda sudah terverifikasi.',
                    'failure_code' => null,
                    'failure_reason' => null,
                    'verification' => null,
                    'user' => new UserResource($user->fresh()),
                    'openwa_reachable' => null,
                ]);
            }

            return ApiResponse::error('Sesi verifikasi WhatsApp tidak ditemukan.', null, 404);
        }

        $openwaReachable = null;

        if ($verification->status === 'pending' && $verification->isExpired()) {
            $verification->update([
                'status' => 'expired',
                'failure_code' => 'expired',
                'failure_reason' => self::EXPIRED_REASON,
            ]);
            $verification->refresh();
        } elseif ($verification->status === 'pending') {
            $pollResult = WhatsAppService::fetchIncomingMessagesForChat($verification->chat_id);
            $openwaReachable = $pollResult['reachable'];

            $cutoffTimestamp = $verification->created_at
                ? $verification->created_at->copy()->subSeconds(5)->timestamp
                : 0;

            $processed = false;
            foreach (array_reverse($pollResult['messages']) as $msg) {
                $msgTs = $msg['timestamp'] ?? null;
                if ($msgTs !== null && $msgTs > 0 && $msgTs < $cutoffTimestamp) {
                    continue;
                }
                $sender = $msg['from'] !== '' ? $msg['from'] : $verification->chat_id;
                $candidates = $msg['sender_candidates'] ?? [$sender];
                $outcome = $this->processIncomingMessage($sender, $msg['body'], $candidates, $verification->id, true);
                if (
                    in_array($outcome['outcome'], ['verified', 'failed'], true)
                    && ($outcome['verification_id'] ?? null) === $verification->id
                ) {
                    $processed = true;
                    break;
                }
            }

            // Jika belum ditemukan di chat target (mis. user mengirim kode dari nomor berbeda),
            // pindai chat pribadi terbaru di OpenWA khusus untuk token sesi aktif ini.
            if (!$processed && $openwaReachable) {
                $crossScan = WhatsAppService::findIncomingMessageByToken($verification->token, $cutoffTimestamp);
                foreach ($crossScan['messages'] as $msg) {
                    $sender = $msg['from'] !== '' ? $msg['from'] : '';
                    if ($sender === '') {
                        continue;
                    }
                    $candidates = $msg['sender_candidates'] ?? [$sender];
                    $outcome = $this->processIncomingMessage($sender, $msg['body'], $candidates, $verification->id, true);
                    if (
                        in_array($outcome['outcome'], ['verified', 'failed'], true)
                        && ($outcome['verification_id'] ?? null) === $verification->id
                    ) {
                        break;
                    }
                }
            }

            $verification->refresh();
        }

        $user = $user->fresh();
        $rawStatus = $verification->status;
        $uiStatus = match ($rawStatus) {
            'verified' => 'verified',
            'failed', 'expired' => 'failed',
            default => 'pending',
        };

        $hintMessage = match ($uiStatus) {
            'verified' => 'Nomor WhatsApp Anda berhasil diverifikasi.',
            'failed' => $verification->failure_reason ?: self::MISMATCH_REASON,
            default => 'Belum ada pesan diterima.',
        };

        return ApiResponse::success('Pemeriksaan status verifikasi selesai.', [
            'status' => $uiStatus,
            'raw_status' => $rawStatus,
            'message_received' => $uiStatus !== 'pending',
            'hint_message' => $hintMessage,
            'failure_code' => $verification->failure_code,
            'failure_reason' => $verification->failure_reason,
            'verification' => $this->formatVerificationPayload($verification),
            'user' => new UserResource($user),
            'openwa_reachable' => $openwaReachable,
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $configuredKey = (string) (Setting::get('openwa_api_key', config('services.openwa.key')) ?? '');
        if ($configuredKey !== '') {
            $providedKey = (string) (
                $request->header('X-API-Key')
                ?? $request->header('api_key')
                ?? $request->bearerToken()
                ?? $request->input('api_key')
                ?? $request->query('api_key')
                ?? ''
            );

            if ($providedKey === '' || !hash_equals($configuredKey, $providedKey)) {
                return ApiResponse::error('Kunci API OpenWA tidak valid.', null, 401);
            }
        }

        $payload = $request->all();

        // Mendukung OpenWA v5.15+ (payload.message), WAHA (payload), OpenWA legacy (data), dan flat payload
        if (isset($payload['payload']['message']) && is_array($payload['payload']['message'])) {
            $data = $payload['payload']['message'];
        } elseif (isset($payload['data']['message']) && is_array($payload['data']['message'])) {
            $data = $payload['data']['message'];
        } elseif (isset($payload['data']) && is_array($payload['data'])) {
            $data = $payload['data'];
        } elseif (isset($payload['payload']) && is_array($payload['payload'])) {
            $data = $payload['payload'];
        } else {
            $data = $payload;
        }

        $fromMe = $data['fromMe'] ?? $payload['fromMe'] ?? false;
        if (filter_var($fromMe, FILTER_VALIDATE_BOOLEAN)) {
            return ApiResponse::success('Pesan keluar diabaikan.', ['outcome' => 'ignored', 'reason' => 'from_me']);
        }

        if (!empty($data['isGroupMsg']) || !empty($data['chat']['isGroup'])) {
            return ApiResponse::success('Pesan grup diabaikan.', ['outcome' => 'ignored', 'reason' => 'group_message']);
        }

        $senderCandidates = array_values(array_unique(array_filter([
            is_string($data['from'] ?? null) ? $data['from'] : null,
            is_string($data['senderId'] ?? null) ? $data['senderId'] : null,
            is_string($data['sender']['id'] ?? null) ? $data['sender']['id'] : null,
            is_string($data['sender']['phoneNumber'] ?? null) ? $data['sender']['phoneNumber'] : null,
            is_string($data['chatId'] ?? null) ? $data['chatId'] : null,
            is_string($data['chat']['id'] ?? null) ? $data['chat']['id'] : null,
            is_string($data['chat']['contact']['id'] ?? null) ? $data['chat']['contact']['id'] : null,
            is_string($data['author'] ?? null) ? $data['author'] : null,
            is_string($payload['from'] ?? null) ? $payload['from'] : null,
            is_string($payload['sender'] ?? null) ? $payload['sender'] : null,
            is_string($payload['chatId'] ?? null) ? $payload['chatId'] : null,
        ])));

        $sender = (string) ($senderCandidates[0] ?? '');

        if ($sender === '' || str_contains($sender, '@g.us')) {
            return ApiResponse::success('Pesan tanpa pengirim pribadi diabaikan.', ['outcome' => 'ignored', 'reason' => 'invalid_sender']);
        }

        $body = (string) (
            $data['body']
            ?? $data['content']
            ?? $data['text']
            ?? $data['message']
            ?? $payload['body']
            ?? $payload['content']
            ?? $payload['text']
            ?? $payload['message']
            ?? ''
        );

        if (trim($body) === '') {
            return ApiResponse::success('Pesan kosong diabaikan.', ['outcome' => 'ignored', 'reason' => 'empty_body']);
        }

        $result = $this->processIncomingMessage($sender, $body, $senderCandidates);

        return ApiResponse::success('Webhook OpenWA diproses.', $result);
    }

    private function processIncomingMessage(
        string $senderRaw,
        string $body,
        array $senderCandidates = [],
        ?string $onlyVerificationId = null,
        bool $fromPolling = false
    ): array {
        if (empty($senderCandidates)) {
            $senderCandidates = [$senderRaw];
        }

        $token = $this->extractToken($body);

        if ($token !== null) {
            $verification = WhatsappVerification::where('token', $token)->first();

            if ($verification) {
                // Saat polling untuk sesi aktif tertentu, abaikan pesan token milik sesi lama agar tidak spam / memblokir sesi baru
                if ($onlyVerificationId !== null && $verification->id !== $onlyVerificationId) {
                    return [
                        'outcome' => 'ignored',
                        'reason' => 'different_session',
                        'verification_id' => $verification->id,
                    ];
                }

                // Sesi yang sudah final (verified/failed/expired/superseded) tidak boleh diproses ulang atau dibalas berulang
                if ($verification->status !== 'pending') {
                    if (!$fromPolling && in_array($verification->status, ['verified', 'superseded'], true)) {
                        $this->sendReplySafe(
                            $senderRaw,
                            'Kode verifikasi ini sudah digunakan atau tidak lagi aktif. Silakan minta kode baru di halaman verifikasi Griya Kinasih.'
                        );
                    }

                    return [
                        'outcome' => 'ignored',
                        'reason' => $verification->status === 'failed' ? 'already_failed' : 'already_used',
                        'verification_id' => $verification->id,
                    ];
                }

                if ($verification->isExpired()) {
                    $updated = WhatsappVerification::where('id', $verification->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'expired',
                            'failure_code' => 'expired',
                            'failure_reason' => self::EXPIRED_REASON,
                            'sender_chat_id' => $senderRaw,
                            'received_message' => $body,
                        ]);

                    if ($updated > 0) {
                        $this->sendReplySafe(
                            $senderRaw,
                            'Kode verifikasi Anda sudah kedaluwarsa. Silakan tekan Coba Lagi pada halaman verifikasi Griya Kinasih.'
                        );
                    }

                    return [
                        'outcome' => 'failed',
                        'reason' => 'expired',
                        'verification_id' => $verification->id,
                    ];
                }

                if (!$this->isSenderMatching($senderCandidates, $verification->chat_id)) {
                    $updated = WhatsappVerification::where('id', $verification->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'failed',
                            'failure_code' => 'mismatch',
                            'failure_reason' => self::MISMATCH_REASON,
                            'sender_chat_id' => $senderRaw,
                            'received_message' => $body,
                        ]);

                    if ($updated > 0) {
                        $this->sendReplySafe(
                            $senderRaw,
                            'Verifikasi gagal: nomor WhatsApp pengirim tidak cocok dengan nomor yang didaftarkan pada akun Griya Kinasih.'
                        );
                    }

                    return [
                        'outcome' => 'failed',
                        'reason' => 'mismatch',
                        'verification_id' => $verification->id,
                    ];
                }

                $verifiedNow = false;
                DB::transaction(function () use ($verification, $senderRaw, $body, &$verifiedNow) {
                    $updated = WhatsappVerification::where('id', $verification->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'verified',
                            'failure_code' => null,
                            'failure_reason' => null,
                            'sender_chat_id' => $senderRaw,
                            'received_message' => $body,
                            'verified_at' => now(),
                        ]);

                    if ($updated === 0) {
                        return;
                    }

                    $verifiedNow = true;
                    $user = $verification->user;
                    if ($user) {
                        $user->update([
                            'phone_number' => $verification->phone_number,
                            'phone_verified_at' => now(),
                        ]);
                    }
                });

                if (!$verifiedNow) {
                    return [
                        'outcome' => 'ignored',
                        'reason' => 'already_used',
                        'verification_id' => $verification->id,
                    ];
                }

                ActivityLog::log(
                    ActivityType::USER,
                    'Nomor WhatsApp pengguna diverifikasi.',
                    "Nomor {$verification->phone_number} berhasil diverifikasi melalui OpenWA untuk user {$verification->user_id}."
                );

                $this->sendReplySafe(
                    $senderRaw,
                    "Nomor WhatsApp Anda ({$verification->phone_number}) berhasil diverifikasi di Griya Kinasih. Silakan kembali ke website untuk melanjutkan."
                );

                return [
                    'outcome' => 'verified',
                    'verification_id' => $verification->id,
                    'phone_number' => $verification->phone_number,
                ];
            }
        }

        // Token tidak ditemukan di DB: cek apakah pengirim memiliki sesi pending dan mengirim pesan format verifikasi
        if (stripos($body, 'GK-') !== false || stripos($body, 'kode verifikasi') !== false) {
            $query = WhatsappVerification::where('status', 'pending')->orderByDesc('created_at');
            if ($onlyVerificationId !== null) {
                $query->where('id', $onlyVerificationId);
            }
            $pendingCandidates = $query->limit(10)->get();

            foreach ($pendingCandidates as $pendingBySender) {
                if ($this->isSenderMatching($senderCandidates, $pendingBySender->chat_id)) {
                    $updated = WhatsappVerification::where('id', $pendingBySender->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'failed',
                            'failure_code' => 'mismatch',
                            'failure_reason' => self::MISMATCH_REASON,
                            'sender_chat_id' => $senderRaw,
                            'received_message' => $body,
                        ]);

                    if ($updated > 0) {
                        $this->sendReplySafe(
                            $senderRaw,
                            'Verifikasi gagal: kode verifikasi tidak cocok. Silakan kirim ulang pesan dari halaman verifikasi Griya Kinasih.'
                        );
                    }

                    return [
                        'outcome' => 'failed',
                        'reason' => 'mismatch',
                        'verification_id' => $pendingBySender->id,
                    ];
                }
            }
        }

        return [
            'outcome' => 'ignored',
            'reason' => 'no_matching_session',
        ];
    }

    /**
     * Cocokkan pengirim pesan (format @c.us, @s.whatsapp.net, atau @lid OpenWA v5) dengan chat_id target.
     */
    private function isSenderMatching(array $senderCandidates, string $expectedChatId): bool
    {
        $expectedDigits = WhatsAppService::normalizeChatIdToDigits($expectedChatId);
        $lidCandidates = [];

        foreach ($senderCandidates as $candidate) {
            $trimmed = trim($candidate);
            if ($trimmed === '') {
                continue;
            }
            if (str_ends_with($trimmed, '@lid')) {
                $lidCandidates[] = $trimmed;
                continue;
            }
            $digits = WhatsAppService::normalizeChatIdToDigits($trimmed);
            if ($digits !== null && $expectedDigits !== null && $digits === $expectedDigits) {
                return true;
            }
        }

        if (!empty($lidCandidates)) {
            $expectedLid = WhatsAppService::resolveLidForChatId($expectedChatId);
            if ($expectedLid !== null && in_array($expectedLid, $lidCandidates, true)) {
                return true;
            }
        }

        return false;
    }

    private function extractToken(string $body): ?string
    {
        if (preg_match('/\b(GK-[A-Z0-9]{4}-[A-Z0-9]{4})\b/i', $body, $matches)) {
            return strtoupper($matches[1]);
        }

        if (preg_match('/\b(GK-[A-Z0-9\-]{4,20})\b/i', $body, $matches)) {
            return strtoupper($matches[1]);
        }

        return null;
    }

    private function generateUniqueToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $part1 = '';
            $part2 = '';
            for ($i = 0; $i < 4; $i++) {
                $part1 .= $alphabet[random_int(0, $maxIndex)];
                $part2 .= $alphabet[random_int(0, $maxIndex)];
            }
            $token = "GK-{$part1}-{$part2}";
        } while (WhatsappVerification::where('token', $token)->exists());

        return $token;
    }

    private function formatVerificationPayload(WhatsappVerification $verification): array
    {
        $botNumber = WhatsAppService::getBotNumber();

        return [
            'verification_id' => $verification->id,
            'status' => $verification->status,
            'phone_number' => $verification->phone_number,
            'chat_id' => $verification->chat_id,
            'token' => $verification->token,
            'bot_number' => $botNumber,
            'message_text' => WhatsAppService::buildVerificationMessage($verification->phone_number, $verification->token),
            'wa_url' => WhatsAppService::buildVerificationUrl($verification->phone_number, $verification->token),
            'failure_code' => $verification->failure_code,
            'failure_reason' => $verification->failure_reason,
            'expires_at' => $verification->expires_at?->toIso8601String(),
            'verified_at' => $verification->verified_at?->toIso8601String(),
        ];
    }

    private function sendReplySafe(string $target, string $message): void
    {
        $enabled = Setting::get('openwa_enabled', config('services.openwa.enabled', 'true'));
        if (filter_var($enabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return;
        }

        $status = WhatsAppService::checkStatus();
        if (empty($status['server_reachable'])) {
            return;
        }

        WhatsAppService::sendMessage($target, $message);
    }
}
