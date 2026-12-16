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
