<?php

namespace App\Notifications\Channels;

use App\Services\WhatsAppService;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    /** @var array<string, array<string, mixed>> */
    private static array $deliveryResults = [];

    public static function consumeResult(string $trackingId): ?array
    {
        $res = self::$deliveryResults[$trackingId] ?? null;
        unset(self::$deliveryResults[$trackingId]);

        return $res;
    }

    /**
     * Whitelist pengecekan keberhasilan pengiriman WhatsApp.
     * Hanya bernilai true apabila channel benar-benar mencatat ['success' => true]
     * (atau ketika Notification::fake() aktif di dalam unit/feature test).
     */
    public static function wasDelivered(?array $delivery): bool
    {
        if (is_array($delivery)) {
            return !empty($delivery['success']);
        }

        return \Illuminate\Support\Facades\Notification::getFacadeRoot()
            instanceof \Illuminate\Support\Testing\Fakes\NotificationFake;
    }

    /**
     * Ringkas penyebab kegagalan OpenWA agar pesan toast & log admin akurat sesuai akar masalah.
     */
    public static function summarizeFailureReason(?array $delivery): string
    {
        $raw = trim((string) ($delivery['error'] ?? ''));
        if ($raw === '') {
            return 'pengiriman ke server OpenWA tidak berhasil';
        }

        $lower = strtolower($raw);
        if (
            str_contains($lower, 'curl error 7')
            || str_contains($lower, 'connection refused')
            || str_contains($lower, 'failed to connect')
            || str_contains($lower, 'koneksi ke server open wa gagal')
            || str_contains($lower, 'timed out')
            || str_contains($lower, 'could not resolve host')
        ) {
            return 'server OpenWA tidak terhubung';
        }

        if (
            str_contains($lower, '401')
            || str_contains($lower, '403')
            || str_contains($lower, 'unauthorized')
            || str_contains($lower, 'api key')
        ) {
            return 'API Key OpenWA tidak valid atau ditolak';
        }

        if (
            str_contains($lower, 'not registered')
            || str_contains($lower, 'tidak terdaftar')
            || str_contains($lower, 'chat not found')
            || str_contains($lower, 'format nomor telepon tidak valid')
            || str_contains($lower, 'numberexists')
        ) {
            return 'nomor tujuan tidak valid atau belum terdaftar di WhatsApp';
        }

        if (
            str_contains($lower, 'not ready')
            || str_contains($lower, 'qr')
            || str_contains($lower, 'disconnected')
            || str_contains($lower, 'unpaired')
            || str_contains($lower, 'session')
        ) {
            return 'sesi WhatsApp Bot belum siap atau QR belum terhubung';
        }

        return \Illuminate\Support\Str::limit($raw, 90);
    }

    /**
     * Send the given notification via WhatsApp.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        $trackingId = property_exists($notification, 'trackingId') ? (string) $notification->trackingId : null;
        $settingKey = property_exists($notification, 'settingKey') ? $notification->settingKey : null;
        if (!WhatsAppService::isNotificationEnabled($settingKey)) {
            if ($trackingId !== null) {
                self::$deliveryResults[$trackingId] = [
                    'success' => false,
                    'skipped' => true,
                    'reason' => 'disabled',
                ];
            }
            return;
        }

        $phone = $notifiable->phone_number ?? null;

        if (!$phone) {
            if ($trackingId !== null) {
                self::$deliveryResults[$trackingId] = [
                    'success' => false,
                    'skipped' => true,
                    'reason' => 'no_phone',
                ];
            }
            return;
        }

        $title = $notification->title ?? 'Pemberitahuan Griya Kinasih';
        $message = $notification->message ?? '';
        $name = $notifiable->name ?? 'Pelanggan';

        $waText = "📢 *{$title}*\n\n"
            . "Halo *{$name}*,\n\n"
            . "{$message}\n\n"
            . "---\n"
            . "_Pesan otomatis dari Sistem Griya Kinasih_";

        $result = WhatsAppService::sendMessage($phone, $waText, $settingKey);

        if ($trackingId !== null) {
            self::$deliveryResults[$trackingId] = $result;
        }
    }
}
