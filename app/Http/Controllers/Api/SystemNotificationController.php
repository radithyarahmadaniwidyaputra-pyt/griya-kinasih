<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\WaitingListStatus;
use App\Helpers\ApiResponse;
use App\Helpers\GeneralNotification;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemNotification\StoreSystemNotificationRequest;
use App\Http\Requests\SystemNotification\UpdateSystemNotificationRequest;
use App\Http\Resources\Api\SystemNotificationResource;
use App\Models\ActivityLog;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SystemNotification::with(['rental.user', 'user']);

        if ($request->user()->role !== Role::ADMIN) {
            $user = $request->user();
            $isActiveTenant = $user->rentals()->where('status', RentalStatus::ACTIVE)->exists();
            $isWaitingList = $user->waitingLists()->where('status', WaitingListStatus::WAITING)->exists();
            $hasOverdueBills = $user->rentals()->whereHas('bills', function ($qb) {
                $qb->whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE]);
            })->exists();

            $audiences = ['all'];
            if ($isActiveTenant) {
                $audiences[] = 'active_tenants';
            }
            if ($isWaitingList) {
                $audiences[] = 'waiting_list';
            }
            if ($hasOverdueBills) {
                $audiences[] = 'overdue_bills';
            }

            $query->where(function ($q) use ($user, $audiences) {
                $q->where('user_id', $user->id)
                  ->orWhereHas('rental', fn($qr) => $qr->where('user_id', $user->id))
                  ->orWhereIn('target_audience', $audiences);
            });
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($request->has('is_read')) {
            $query->where('is_read', filter_var($request->query('is_read'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($targetAudience = $request->query('target_audience')) {
            $query->where('target_audience', $targetAudience);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data notifikasi berhasil diambil.',
            SystemNotificationResource::collection($notifications)->response()->getData(true)
        );
    }

    public function store(StoreSystemNotificationRequest $request): JsonResponse
    {
        $notification = SystemNotification::create($request->validated());
        $notification->refresh();

        return ApiResponse::success(
            'Notifikasi berhasil dibuat.',
            new SystemNotificationResource($notification->load(['rental.user', 'user'])),
            201
        );
    }

    public function show(Request $request, SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->load(['rental.user', 'user']);

        $user = $request->user();
        $hasAccess = $user->role === Role::ADMIN
            || $systemNotification->user_id === $user->id
            || ($systemNotification->rental && $systemNotification->rental->user_id === $user->id)
            || in_array($systemNotification->target_audience, ['all', 'active_tenants', 'waiting_list', 'overdue_bills'], true);

        if (!$hasAccess) {
            return ApiResponse::error('Anda tidak memiliki akses ke notifikasi ini.', null, 403);
        }

        return ApiResponse::success(
            'Detail notifikasi berhasil diambil.',
            new SystemNotificationResource($systemNotification)
        );
    }

    public function update(UpdateSystemNotificationRequest $request, SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->update($request->validated());

        return ApiResponse::success(
            'Notifikasi berhasil diperbarui.',
            new SystemNotificationResource($systemNotification->load(['rental.user', 'user']))
        );
    }

    public function destroy(SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->delete();

        return ApiResponse::success(
            'Notifikasi berhasil dihapus.'
        );
    }

    public function send(SystemNotification $systemNotification): JsonResponse
    {
        $systemNotification->load(['rental.user', 'user']);

        $targets = collect();

        switch ($systemNotification->target_audience) {
            case 'all':
                $targets = User::where('role', Role::USER)->get();
                break;

            case 'active_tenants':
                $targets = User::whereHas('rentals', function ($q) {
                    $q->where('status', RentalStatus::ACTIVE);
                })->get();
                break;

            case 'waiting_list':
                $targets = User::whereHas('waitingLists', function ($q) {
                    $q->where('status', WaitingListStatus::WAITING);
                })->get();
                break;

            case 'overdue_bills':
                $targets = User::whereHas('rentals.bills', function ($q) {
                    $q->whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE]);
                })->get();
                break;

            default:
                if ($systemNotification->rental?->user) {
                    $targets->push($systemNotification->rental->user);
                } elseif ($systemNotification->user) {
                    $targets->push($systemNotification->user);
                }
                break;
        }

        if ($targets->isEmpty()) {
            return ApiResponse::error('Tidak ada target penerima yang ditemukan untuk notifikasi ini.', null, 404);
        }

        $waEnabled = WhatsAppService::isNotificationEnabled();
        $sentCount = 0;
        $waEligibleCount = 0;
        $waSentCount = 0;
        $waFailedCount = 0;
        $lastError = null;

        foreach ($targets->unique('id') as $targetUser) {
            $notif = new GeneralNotification(
                $systemNotification->title,
                $systemNotification->message
            );
            $targetUser->notify($notif);
            $sentCount++;

            if (!empty($targetUser->phone_number)) {
                $waEligibleCount++;
                if ($waEnabled) {
                    $delivery = $notif->lastDeliveryResult();
                    if (!\App\Notifications\Channels\WhatsAppChannel::wasDelivered($delivery)) {
                        $waFailedCount++;
                        $lastError = is_array($delivery) ? ($delivery['error'] ?? 'Pengiriman ke server OpenWA gagal.') : 'Channel WhatsApp tidak mengembalikan konfirmasi pengiriman.';
                    } else {
                        $waSentCount++;
                    }
                }
            }
        }

        if (!$waEnabled) {
            ActivityLog::log(
                ActivityType::SYSTEM,
                "Notifikasi sistem diproses (WA nonaktif).",
                "Notifikasi '{$systemNotification->title}' tersedia di in-app untuk {$sentCount} penerima; pengiriman WhatsApp sedang nonaktif."
            );

            return ApiResponse::success(
                "Notifikasi diproses untuk {$sentCount} pengguna (pengiriman WhatsApp sedang dinonaktifkan di Pengaturan OpenWA).",
                [
                    'target_count' => $sentCount,
                    'whatsapp_sent' => 0,
                    'whatsapp_failed' => 0,
                    'whatsapp_status' => 'disabled',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        if ($waFailedCount > 0 && $waSentCount === 0) {
            $reasonSummary = \App\Notifications\Channels\WhatsAppChannel::summarizeFailureReason(['error' => $lastError]);
            ActivityLog::log(
                ActivityType::SYSTEM,
                "Notifikasi sistem diproses (WhatsApp gagal).",
                "Notifikasi '{$systemNotification->title}' tersimpan di in-app untuk {$sentCount} penerima, namun gagal dikirim via WhatsApp ke {$waFailedCount} penerima: {$lastError}"
            );

            return ApiResponse::success(
                "Notifikasi in-app tersimpan untuk {$sentCount} pengguna, namun gagal dikirim via WhatsApp ke {$waFailedCount} penerima ({$reasonSummary}).",
                [
                    'target_count' => $sentCount,
                    'whatsapp_sent' => 0,
                    'whatsapp_failed' => $waFailedCount,
                    'whatsapp_status' => 'failed',
                    'whatsapp_delivered' => false,
                    'whatsapp_error' => $lastError,
                ]
            );
        }

        if ($waFailedCount > 0 && $waSentCount > 0) {
            $reasonSummary = \App\Notifications\Channels\WhatsAppChannel::summarizeFailureReason(['error' => $lastError]);
            ActivityLog::log(
                ActivityType::SYSTEM,
                "Notifikasi sistem terkirim sebagian via WhatsApp.",
                "Notifikasi '{$systemNotification->title}' terkirim via WhatsApp ke {$waSentCount} penerima dan gagal ke {$waFailedCount} penerima: {$lastError}"
            );

            return ApiResponse::success(
                "Notifikasi WhatsApp terkirim ke {$waSentCount} penerima, namun gagal ke {$waFailedCount} dari {$waEligibleCount} pengguna ({$reasonSummary}; notifikasi in-app tetap tersimpan).",
                [
                    'target_count' => $sentCount,
                    'whatsapp_sent' => $waSentCount,
                    'whatsapp_failed' => $waFailedCount,
                    'whatsapp_status' => 'partial',
                    'whatsapp_delivered' => false,
                    'whatsapp_error' => $lastError,
                ]
            );
        }

        if ($waEligibleCount === 0) {
            ActivityLog::log(
                ActivityType::SYSTEM,
                "Notifikasi sistem diproses (tanpa nomor WA).",
                "Notifikasi '{$systemNotification->title}' tersimpan di in-app untuk {$sentCount} penerima (tidak ada nomor WhatsApp terdaftar)."
            );

            return ApiResponse::success(
                "Notifikasi in-app tersimpan untuk {$sentCount} pengguna (penerima belum memiliki nomor WhatsApp terdaftar).",
                [
                    'target_count' => $sentCount,
                    'whatsapp_sent' => 0,
                    'whatsapp_failed' => 0,
                    'whatsapp_status' => 'no_phone',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        ActivityLog::log(
            ActivityType::SYSTEM,
            "Notifikasi sistem dikirimkan.",
            "Notifikasi '{$systemNotification->title}' berhasil dikirimkan via WhatsApp (OpenWA) ke {$waSentCount} dari {$sentCount} penerima."
        );

        return ApiResponse::success(
            "Notifikasi berhasil dikirimkan via WhatsApp (OpenWA) ke {$waSentCount} dari {$sentCount} pengguna terdaftar.",
            [
                'target_count' => $sentCount,
                'whatsapp_sent' => $waSentCount,
                'whatsapp_failed' => 0,
                'whatsapp_status' => 'sent',
                'whatsapp_delivered' => true,
            ]
        );
    }

    private function resolveUserAudiences(User $user): array
    {
        $audiences = ['all'];
        if ($user->rentals()->where('status', RentalStatus::ACTIVE)->exists()) {
            $audiences[] = 'active_tenants';
        }
        if ($user->waitingLists()->where('status', WaitingListStatus::WAITING)->exists()) {
            $audiences[] = 'waiting_list';
        }
        if ($user->rentals()->whereHas('bills', function ($qb) {
            $qb->whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE]);
        })->exists()) {
            $audiences[] = 'overdue_bills';
        }

        return $audiences;
    }

    public function markAsRead(Request $request, SystemNotification $systemNotification): JsonResponse
    {
        $user = $request->user();
        $audiences = $this->resolveUserAudiences($user);
        $hasAccess = $user->role === Role::ADMIN
            || $systemNotification->user_id === $user->id
            || ($systemNotification->rental && $systemNotification->rental->user_id === $user->id)
            || in_array($systemNotification->target_audience, $audiences, true);

        if (!$hasAccess) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        $systemNotification->update([
            'is_read' => true,
            'read_at' => Carbon::now(),
        ]);

        return ApiResponse::success(
            'Notifikasi berhasil ditandai telah dibaca.',
            new SystemNotificationResource($systemNotification->load(['rental.user', 'user']))
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $audiences = $this->resolveUserAudiences($user);

        $affected = SystemNotification::where(function ($q) use ($user, $audiences) {
            $q->where('user_id', $user->id)
              ->orWhereHas('rental', fn($qr) => $qr->where('user_id', $user->id))
              ->orWhereIn('target_audience', $audiences);
        })
        ->where('is_read', false)
        ->update([
            'is_read' => true,
            'read_at' => Carbon::now(),
        ]);

        return ApiResponse::success(
            "Semua notifikasi ({$affected}) berhasil ditandai telah dibaca."
        );
    }
}
