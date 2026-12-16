<?php

namespace App\Helpers;

use App\Notifications\Channels\WhatsAppChannel;
use App\Services\WhatsAppService;
use Illuminate\Notifications\Notification;

class GeneralNotification extends Notification
{
    public string $title;
    public string $message;
    public ?string $settingKey;
    public string $trackingId;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $title, string $message, ?string $settingKey = null)
    {
        $this->title = $title;
        $this->message = $message;
        $this->settingKey = $settingKey;
        $this->trackingId = uniqid('wa_', true);
    }

    public function lastDeliveryResult(): ?array
    {
        return WhatsAppChannel::consumeResult($this->trackingId);
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (!WhatsAppService::isNotificationEnabled($this->settingKey)) {
            return [];
        }

        return [WhatsAppChannel::class];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'setting_key' => $this->settingKey,
        ];
    }
}
