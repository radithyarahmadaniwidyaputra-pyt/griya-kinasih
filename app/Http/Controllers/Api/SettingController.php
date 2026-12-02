<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = auth('sanctum')->user() ?? $request->user();
        $isAdmin = $user && $user->role === Role::ADMIN;

        $query = Setting::query();

        if (!$isAdmin) {
            $query->where('is_public', true);
        }

        if ($group = $request->query('group')) {
            $query->where('group', $group);
        }

        $settings = $query->get();

        $dictionary = [];
        $list = [];

        foreach ($settings as $setting) {
            $dictionary[$setting->key] = $setting->value;
            $list[] = [
                'key' => $setting->key,
                'value' => $setting->value,
                'group' => $setting->group,
                'is_public' => (bool) $setting->is_public,
                'updated_at' => $setting->updated_at,
            ];
        }

        if (!$group || $group === 'payment') {
            $envClientKey = config('services.midtrans.client_key');
            $envServerKey = config('services.midtrans.server_key');
            $isProd = (bool) config('services.midtrans.is_production', false);

            if (!empty($envClientKey)) {
                $dictionary['midtrans_client_key'] = $envClientKey;
            }
            $dictionary['midtrans_snap_url'] = $isProd
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js';
            $dictionary['midtrans_configured'] = (!empty($envServerKey) && !empty($envClientKey)) ? 'true' : 'false';
        }

        return ApiResponse::success('Data pengaturan berhasil diambil.', [
            'dictionary' => $dictionary,
            'items' => $list,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'settings' => 'nullable|array',
            'items' => 'nullable|array',
            'items.*.key' => 'required_with:items|string',
            'items.*.value' => 'nullable',
            'items.*.group' => 'nullable|string',
            'items.*.is_public' => 'nullable|boolean',
        ]);

        $updatedCount = 0;

        // Mendukung format key-value: {"settings": {"contact_phone": "+6281...", "notify_bill": "true"}}
        if ($settingsMap = $request->input('settings')) {
            foreach ($settingsMap as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value]
                );
                $updatedCount++;
            }
        }

        // Mendukung format list item: {"items": [{"key": "contact_phone", "value": "+6281...", "is_public": true}]}
        if ($items = $request->input('items')) {
            foreach ($items as $item) {
                $rawVal = $item['value'] ?? null;
                $payload = ['value' => is_bool($rawVal) ? ($rawVal ? 'true' : 'false') : ($rawVal === null ? null : (string) $rawVal)];
                if (isset($item['group'])) {
                    $payload['group'] = $item['group'];
                }
                if (isset($item['is_public'])) {
                    $payload['is_public'] = (bool) $item['is_public'];
                }
                Setting::updateOrCreate(['key' => $item['key']], $payload);
                $updatedCount++;
            }
        }

        // Jika user langsung mengirimkan payload flat json { "contact_phone": "..." }
        if (!$request->has('settings') && !$request->has('items')) {
            $allInputs = $request->except(['_token', '_method']);
            foreach ($allInputs as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value]
                );
                $updatedCount++;
            }
        }

        ActivityLog::log(
            ActivityType::SYSTEM,
            "Pengaturan sistem diperbarui.",
            "Admin memperbarui konfigurasi sistem ({$updatedCount} item diubah/disimpan)."
        );

        $allSettings = Setting::all();
        $dictionary = [];
        foreach ($allSettings as $s) {
            $dictionary[$s->key] = $s->value;
        }

        return ApiResponse::success(
            "Berhasil memperbarui {$updatedCount} pengaturan sistem.",
            [
                'dictionary' => $dictionary,
            ]
        );
    }

    public function checkWhatsAppStatus(): JsonResponse
    {
        $status = \App\Services\WhatsAppService::checkStatus();
        $status['notification_toggles'] = \App\Services\WhatsAppService::getNotificationToggles();

        return ApiResponse::success('Status koneksi Open WA berhasil diperiksa.', $status);
    }

    public function testWhatsApp(Request $request): JsonResponse
    {
        $request->validate([
            'phone_number' => 'required|string',
            'message' => 'nullable|string',
        ]);

        $message = $request->input('message', 'Halo! Ini adalah pesan uji coba koneksi Open WA dari sistem Griya Kinasih.');
        $result = \App\Services\WhatsAppService::sendMessage($request->input('phone_number'), $message);

        if (!$result['success']) {
            return ApiResponse::error(
                'Gagal mengirim pesan WhatsApp: ' . ($result['error'] ?? 'Terjadi kesalahan pada server Open WA.'),
                [
                    'error_detail' => $result['error'] ?? null,
                    'status' => \App\Services\WhatsAppService::checkStatus(),
                ],
                500
            );
        }

        return ApiResponse::success(
            'Pesan WhatsApp uji coba berhasil dikirimkan.',
            [
                'phone_number' => $request->input('phone_number'),
                'chat_id' => \App\Services\WhatsAppService::formatChatId($request->input('phone_number')),
                'result' => $result['response'] ?? null,
            ]
        );
    }
}
