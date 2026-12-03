<?php

namespace App\Notifications\Channels;

use App\Services\WhatsAppService;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    /**
     * Send the given notification via WhatsApp.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        $settingKey = property_exists($notification, 'settingKey') ? $notification->settingKey : null;
        if (!WhatsAppService::isNotificationEnabled($settingKey)) {
            return;
        }

        $phone = $notifiable->phone_number ?? null;

        if (!$phone) {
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

        WhatsAppService::sendMessage($phone, $waText, $settingKey);
    }
}
