<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Contact & Info (Public)
            ['key' => 'contact_name', 'value' => 'Pengelola Griya Kinasih', 'group' => 'contact', 'is_public' => true],
            ['key' => 'contact_phone', 'value' => '+6281234567890', 'group' => 'contact', 'is_public' => true],
            ['key' => 'contact_email', 'value' => 'admin@griyakinasih.com', 'group' => 'contact', 'is_public' => true],
            ['key' => 'contact_address', 'value' => 'Jl. Babarsari No. 12, Depok, Sleman, D.I. Yogyakarta 55281', 'group' => 'contact', 'is_public' => true],
            ['key' => 'maps_url', 'value' => 'https://maps.google.com/?q=-7.7794,110.4158', 'group' => 'contact', 'is_public' => true],

            // Notification Toggles
            ['key' => 'notify_payment', 'value' => 'true', 'group' => 'notification', 'is_public' => false],
            ['key' => 'notify_bill', 'value' => 'true', 'group' => 'notification', 'is_public' => false],
            ['key' => 'notify_rental_end', 'value' => 'true', 'group' => 'notification', 'is_public' => false],
            ['key' => 'notify_rental_expiry', 'value' => 'true', 'group' => 'notification', 'is_public' => false],
            ['key' => 'notify_waiting_list', 'value' => 'true', 'group' => 'notification', 'is_public' => false],

            // Payment / Midtrans
            ['key' => 'payment_gateway_enabled', 'value' => 'true', 'group' => 'payment', 'is_public' => true],
            ['key' => 'midtrans_is_production', 'value' => 'false', 'group' => 'payment', 'is_public' => false],
            ['key' => 'midtrans_client_key', 'value' => env('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-TEST'), 'group' => 'payment', 'is_public' => true],
            ['key' => 'midtrans_snap_url', 'value' => 'https://app.sandbox.midtrans.com/snap/snap.js', 'group' => 'payment', 'is_public' => true],

            // WhatsApp / Open WA
            ['key' => 'openwa_url', 'value' => env('OPENWA_URL', 'http://localhost:8080'), 'group' => 'whatsapp', 'is_public' => false],
            ['key' => 'openwa_enabled', 'value' => env('OPENWA_ENABLED', 'true'), 'group' => 'whatsapp', 'is_public' => false],
            ['key' => 'openwa_api_key', 'value' => env('OPENWA_API_KEY', ''), 'group' => 'whatsapp', 'is_public' => false],
            ['key' => 'openwa_bot_number', 'value' => env('OPENWA_BOT_NUMBER', '6287869222283'), 'group' => 'whatsapp', 'is_public' => false],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
