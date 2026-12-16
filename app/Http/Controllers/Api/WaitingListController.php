<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationType;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\WaitingListStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\WaitingList\StoreWaitingListRequest;
use App\Http\Requests\WaitingList\UpdateWaitingListRequest;
use App\Http\Resources\Api\WaitingListResource;
use App\Models\SystemNotification;
use App\Models\WaitingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\Role;
use App\Helpers\GeneralNotification;
use App\Services\BookingExpiryService;
use App\Services\WhatsAppService;
use Carbon\Carbon;

class WaitingListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        BookingExpiryService::processExpiredWaitingLists();

        $query = WaitingList::with(['user', 'property.images']);

        if ($request->user()->role !== Role::ADMIN) {
            $query->where('user_id', $request->user()->id);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($qUser) use ($search) {
                    $qUser->where('name', 'like', "%{$search}%")
                          ->orWhere('phone_number', 'like', "%{$search}%");
                })->orWhereHas('property', function ($qProperty) use ($search) {
                    $qProperty->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($type = $request->query('type')) {
            $query->whereHas('property', function ($qProperty) use ($type) {
                $qProperty->where('type', $type);
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $waitingLists = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data waiting list berhasil diambil.',
            WaitingListResource::collection($waitingLists)->response()->getData(true)
        );
    }

    public function store(StoreWaitingListRequest $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        BookingExpiryService::processExpiredWaitingLists();

        if ($request->user()->role === Role::USER && !$request->user()->isWhatsappVerified()) {
            return ApiResponse::error('Silakan verifikasi nomor WhatsApp Anda terlebih dahulu sebelum mendaftar waiting list.', null, 403);
        }

        $property = \App\Models\Property::findOrFail($request->property_id);

        $now = Carbon::now();
        $activeOffersCount = WaitingList::where('property_id', $property->id)
            ->where('status', WaitingListStatus::OFFERED)
            ->where(function ($q) use ($now) {
                $q->whereNull('confirmation_deadline_at')
                  ->orWhere('confirmation_deadline_at', '>=', $now);
            })
            ->count();

        if (((int) $property->occupied_unit + $activeOffersCount) < (int) $property->unit) {
            return ApiResponse::error('Properti ini masih tersedia, Anda bisa langsung menyewanya tanpa perlu masuk antrean.', null, 400);
        }

        $alreadyWaiting = WaitingList::where('user_id', $request->user()->id)
            ->where('property_id', $request->property_id)
            ->whereIn('status', [WaitingListStatus::WAITING, WaitingListStatus::OFFERED])
            ->exists();

        if ($alreadyWaiting) {
            return ApiResponse::error('Anda sudah terdaftar di waiting list untuk properti ini.', null, 400);
        }

        $waitingList = WaitingList::create([
            'user_id' => $request->user()->id,
            'property_id' => $request->property_id,
            'status' => WaitingListStatus::WAITING,
        ]);

        $waitingList->load('property');

        $wlTitle = "Terdaftar di Waiting List: {$waitingList->property->name}";
        $wlMsg = "Halo {$request->user()->name}, Anda berhasil masuk antrean waiting list untuk properti {$waitingList->property->name}. Kami akan menghubungi Anda via WhatsApp begitu unit tersedia.";

        SystemNotification::create([
            'user_id' => $request->user()->id,
            'title' => $wlTitle,
            'message' => $wlMsg,
            'type' => NotificationType::WAITING_LIST_UPDATE,
            'target_audience' => 'single',
        ]);

        $request->user()->notify(new GeneralNotification($wlTitle, $wlMsg, 'notify_waiting_list'));

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Pengguna baru mendaftar waiting list.",
            "{$request->user()->name} masuk ke antrean properti {$waitingList->property->name}."
        );

        return ApiResponse::success(
            'Berhasil masuk ke dalam daftar tunggu.',
            new WaitingListResource($waitingList->load(['user', 'property.images'])),
            201
        );
    }

    public function show(Request $request, WaitingList $waitingList): JsonResponse
    {
        if ($request->user()->role !== Role::ADMIN && $waitingList->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        return ApiResponse::success(
            'Detail waiting list berhasil diambil.',
            new WaitingListResource($waitingList->load(['user', 'property.images']))
        );
    }

    public function update(UpdateWaitingListRequest $request, WaitingList $waitingList): JsonResponse
    {
        $validated = $request->validated();
        $previousStatus = $waitingList->status;
        $targetStatus = isset($validated['status'])
            ? ($validated['status'] instanceof WaitingListStatus ? $validated['status'] : WaitingListStatus::from((string) $validated['status']))
            : $previousStatus;

        $notifyOffered = false;

        $txError = \Illuminate\Support\Facades\DB::transaction(function () use ($waitingList, &$validated, $previousStatus, $targetStatus, &$notifyOffered) {
            $lockedWl = WaitingList::lockForUpdate()->findOrFail($waitingList->id);
            $property = \App\Models\Property::lockForUpdate()->findOrFail($lockedWl->property_id);

            if ($targetStatus === WaitingListStatus::OFFERED && $previousStatus !== WaitingListStatus::OFFERED) {
                if ($property->status === PropertyStatus::MAINTENANCE) {
                    return ApiResponse::error('Properti sedang dalam pemeriksaan/perbaikan sehingga belum dapat ditawarkan.', null, 400);
                }

                $actualOccupied = \App\Models\Rental::where('property_id', $property->id)
                    ->whereIn('status', [
                        \App\Enums\RentalStatus::PAYMENT,
                        \App\Enums\RentalStatus::PENDING,
                        \App\Enums\RentalStatus::ACTIVE,
                    ])
                    ->count();
                $effectiveOccupied = max((int) $property->occupied_unit, $actualOccupied);

                $now = Carbon::now();
                $otherActiveOffers = WaitingList::where('property_id', $property->id)
                    ->where('id', '!=', $lockedWl->id)
                    ->where('status', WaitingListStatus::OFFERED)
                    ->where(function ($q) use ($now) {
                        $q->whereNull('confirmation_deadline_at')
                          ->orWhere('confirmation_deadline_at', '>=', $now);
                    })
                    ->count();

                if (($effectiveOccupied + $otherActiveOffers) >= (int) $property->unit) {
                    return ApiResponse::error('Seluruh unit properti masih terisi atau sedang ditawarkan ke pengantre lain.', null, 400);
                }

                $nowOffer = !empty($validated['offered_at'])
                    ? Carbon::parse($validated['offered_at'])
                    : Carbon::now();
                $validated['offered_at'] = $nowOffer;
                $validated['confirmation_deadline_at'] = !empty($validated['confirmation_deadline_at'])
                    ? Carbon::parse($validated['confirmation_deadline_at'])
                    : $nowOffer->copy()->addHours(BookingExpiryService::BOOKING_PAYMENT_HOURS);
                $notifyOffered = true;
            }

            $lockedWl->update($validated);

            return null;
        });

        if ($txError instanceof JsonResponse) {
            return $txError;
        }

        $waitingList->refresh()->load(['user', 'property']);

        if ($notifyOffered && $waitingList->user && $waitingList->property) {
            $deadlineStr = Carbon::parse($waitingList->confirmation_deadline_at)->translatedFormat('d F Y H:i');
            $offerMsg = "Halo {$waitingList->user->name}, giliran Anda telah tiba! Kamar {$waitingList->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum {$deadlineStr}.";
            SystemNotification::create([
                'user_id' => $waitingList->user->id,
                'title' => 'Kabar Baik! Kamar Tersedia',
                'message' => $offerMsg,
                'type' => NotificationType::WAITING_LIST_UPDATE,
                'target_audience' => 'single',
            ]);
            $waitingList->user->notify(new GeneralNotification('Kabar Baik! Kamar Tersedia', $offerMsg, 'notify_waiting_list'));
        } elseif (
            $previousStatus === WaitingListStatus::OFFERED
            && !in_array($waitingList->status, [WaitingListStatus::OFFERED, WaitingListStatus::CONFIRMED], true)
            && $waitingList->property
        ) {
            BookingExpiryService::offerAvailableUnitsToWaitingList($waitingList->property);
        }

        return ApiResponse::success(
            'Data waiting list berhasil diperbarui.',
            new WaitingListResource($waitingList->load(['user', 'property']))
        );
    }

    public function cancel(Request $request, WaitingList $waitingList): JsonResponse
    {
        if ($request->user()->role !== Role::ADMIN && $request->user()->id !== $waitingList->user_id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if (!in_array($waitingList->status, [WaitingListStatus::WAITING, WaitingListStatus::OFFERED], true)) {
            return ApiResponse::error('Daftar tunggu ini sudah tidak dapat dibatalkan.', null, 400);
        }

        $wasOffered = $waitingList->status === WaitingListStatus::OFFERED;
        $waitingList->load('property');

        $waitingList->update([
            'status' => WaitingListStatus::CANCELLED,
        ]);

        if ($wasOffered && $waitingList->property) {
            BookingExpiryService::offerAvailableUnitsToWaitingList($waitingList->property);
        }

        return ApiResponse::success(
            'Daftar tunggu berhasil dibatalkan.',
            new WaitingListResource($waitingList->load(['user', 'property.images']))
        );
    }

    public function confirm(Request $request, WaitingList $waitingList): JsonResponse
    {
        if ($request->user()->id !== $waitingList->user_id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if ($waitingList->status !== WaitingListStatus::OFFERED) {
            return ApiResponse::error('Status daftar tunggu tidak valid untuk dikonfirmasi.', null, 400);
        }

        if ($waitingList->confirmation_deadline_at !== null && $waitingList->confirmation_deadline_at < Carbon::now()) {
            return ApiResponse::error('Batas waktu konfirmasi telah habis.', null, 400);
        }

        $maxStartDate = Carbon::today()->addDays(7)->toDateString();
        $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today', "before_or_equal:{$maxStartDate}"],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Tanggal mulai sewa maksimal adalah H+7 (7 hari dari hari ini).',
        ]);

        $startDate = Carbon::parse($request->start_date);

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $waitingList, $startDate) {
            $lockedWl = WaitingList::lockForUpdate()->findOrFail($waitingList->id);
            if ($lockedWl->status !== WaitingListStatus::OFFERED) {
                return ['error' => ApiResponse::error('Status daftar tunggu tidak valid untuk dikonfirmasi.', null, 400)];
            }
            if ($lockedWl->confirmation_deadline_at && $lockedWl->confirmation_deadline_at < Carbon::now()) {
                return ['error' => ApiResponse::error('Batas waktu konfirmasi telah habis.', null, 400)];
            }

            $property = \App\Models\Property::lockForUpdate()->findOrFail($lockedWl->property_id);
            if ($property->status === PropertyStatus::MAINTENANCE) {
                return ['error' => ApiResponse::error('Properti ini sedang dalam pemeriksaan/perbaikan.', null, 400)];
            }

            $actualOccupied = \App\Models\Rental::where('property_id', $property->id)
                ->whereIn('status', [
                    \App\Enums\RentalStatus::PAYMENT,
                    \App\Enums\RentalStatus::PENDING,
                    \App\Enums\RentalStatus::ACTIVE,
                ])
                ->count();
            $effectiveOccupied = max((int) $property->occupied_unit, $actualOccupied);

            $now = Carbon::now();
            $otherActiveOffersCount = WaitingList::where('property_id', $property->id)
                ->where('id', '!=', $lockedWl->id)
                ->where('status', WaitingListStatus::OFFERED)
                ->where(function ($q) use ($now) {
                    $q->whereNull('confirmation_deadline_at')
                      ->orWhere('confirmation_deadline_at', '>=', $now);
                })
                ->count();

            if (($effectiveOccupied + $otherActiveOffersCount) >= (int) $property->unit) {
                return ['error' => ApiResponse::error('Maaf, properti sudah diambil orang lain atau penuh kembali.', null, 400)];
            }

            $endDate = $startDate->copy();
            if ($property->duration === PropertyDuration::ANNUAL) {
                $endDate->addYear();
            } else {
                $endDate->addMonth();
            }

            $rental = \App\Models\Rental::create([
                'user_id' => $lockedWl->user_id,
                'property_id' => $property->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'duration_count' => 1,
                'status' => \App\Enums\RentalStatus::PAYMENT,
            ]);

            \App\Models\Bill::create([
                'rental_id' => $rental->id,
                'amount' => $property->price,
                'due_date' => Carbon::now()->addHours(24),
                'period_start' => $startDate,
                'period_end' => $endDate,
                'status' => \App\Enums\BillStatus::PENDING,
            ]);

            $newOccupied = min((int) $property->unit, $effectiveOccupied + 1);
            $property->update([
                'occupied_unit' => $newOccupied,
                'status' => ($newOccupied >= (int) $property->unit && $property->status !== PropertyStatus::MAINTENANCE)
                    ? PropertyStatus::FULL
                    : $property->status,
            ]);
            $property->refresh();

            $lockedWl->update(['status' => WaitingListStatus::CONFIRMED]);

            SystemNotification::create([
                'user_id' => $lockedWl->user_id,
                'rental_id' => $rental->id,
                'title' => 'Booking Menunggu Pembayaran',
                'message' => "Konfirmasi antrean {$property->name} berhasil. Selesaikan pembayaran dalam 1x24 jam.",
                'type' => NotificationType::RENTAL_UPDATE,
                'target_audience' => 'single',
            ]);

            return ['rental' => $rental, 'property' => $property];
        });

        if (isset($txResult['error'])) {
            return $txResult['error'];
        }

        $rental = $txResult['rental'];
        $property = $txResult['property'];

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Pengguna mengonfirmasi penawaran waiting list.",
            "{$request->user()->name} mengonfirmasi penawaran unit {$property->name} dari antrean waiting list."
        );

        $request->user()->notify(new GeneralNotification(
            "Konfirmasi Kamar Berhasil - Lanjut ke Pembayaran",
            "Halo {$request->user()->name}, konfirmasi kamar {$property->name} telah sukses dicatat! Tagihan pertama Anda telah dibuat. Silakan lunasi dalam waktu 1x24 jam untuk mengamankan pesanan Anda.",
            'notify_payment'
        ));

        return ApiResponse::success(
            'Penawaran berhasil dikonfirmasi. Silakan lakukan pembayaran.',
            new \App\Http\Resources\Api\RentalResource($rental->load(['user', 'property.images', 'bills.payments']))
        );
    }

    public function notify(Request $request, WaitingList $waitingList): JsonResponse
    {
        $waitingList->load(['user', 'property']);

        if (!$waitingList->user) {
            return ApiResponse::error('Pengguna tidak ditemukan untuk data antrean ini.', null, 404);
        }

        $title = $request->input('title', "Pemberitahuan Antrean Properti: {$waitingList->property->name}");
        $message = $request->input('message', "Halo {$waitingList->user->name}, kami menginformasikan perkembangan antrean sewa Anda untuk properti {$waitingList->property->name}. Silakan cek aplikasi Griya Kinasih untuk update terbaru.");

        SystemNotification::create([
            'user_id' => $waitingList->user->id,
            'title' => $title,
            'message' => $message,
            'type' => NotificationType::WAITING_LIST_UPDATE,
            'target_audience' => 'single',
        ]);

        $notif = new GeneralNotification($title, $message, 'notify_waiting_list');
        $waitingList->user->notify($notif);

        $contactTarget = $waitingList->user->phone_number ?: $waitingList->user->name;

        if (!WhatsAppService::isNotificationEnabled('notify_waiting_list')) {
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Pemberitahuan manual waiting list dicatat (WA nonaktif).",
                "Notifikasi in-app antrean {$waitingList->property->name} dicatat untuk {$waitingList->user->name} ({$contactTarget}); pengiriman WhatsApp sedang nonaktif."
            );

            return ApiResponse::success(
                "Pemberitahuan antrean dicatat di notifikasi sistem (notifikasi WhatsApp waiting list sedang nonaktif di Pengaturan).",
                [
                    'in_app_saved' => true,
                    'whatsapp_status' => 'disabled',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        if (empty($waitingList->user->phone_number)) {
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Pemberitahuan manual waiting list dicatat (tanpa nomor WA).",
                "Notifikasi in-app antrean {$waitingList->property->name} dicatat untuk {$waitingList->user->name} (belum memiliki nomor WhatsApp terdaftar)."
            );

            return ApiResponse::success(
                "Pemberitahuan antrean dicatat di notifikasi sistem (pengguna belum memiliki nomor WhatsApp terdaftar).",
                [
                    'in_app_saved' => true,
                    'whatsapp_status' => 'no_phone',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        $delivery = $notif->lastDeliveryResult();
        if (!\App\Notifications\Channels\WhatsAppChannel::wasDelivered($delivery)) {
            $errDetail = is_array($delivery) ? ($delivery['error'] ?? 'Pengiriman ke server OpenWA gagal.') : 'Channel WhatsApp tidak mengembalikan konfirmasi pengiriman.';
            $reasonSummary = \App\Notifications\Channels\WhatsAppChannel::summarizeFailureReason(is_array($delivery) ? $delivery : ['error' => $errDetail]);
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Pemberitahuan manual waiting list dicatat (WhatsApp gagal).",
                "Notifikasi in-app antrean {$waitingList->property->name} untuk {$waitingList->user->name} ({$contactTarget}) tersimpan, namun pengiriman WhatsApp gagal: {$errDetail}"
            );

            return ApiResponse::success(
                "Pemberitahuan antrean tersimpan di notifikasi in-app, namun gagal dikirim via WhatsApp ({$reasonSummary}).",
                [
                    'in_app_saved' => true,
                    'whatsapp_status' => 'failed',
                    'whatsapp_delivered' => false,
                    'whatsapp_error' => $errDetail,
                ]
            );
        }

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Pemberitahuan manual waiting list dikirim.",
            "Admin mengirimkan pemberitahuan via WhatsApp ke {$waitingList->user->name} ({$contactTarget}) untuk antrean properti {$waitingList->property->name}."
        );

        return ApiResponse::success(
            "Pemberitahuan antrean berhasil dikirimkan via WhatsApp ke {$waitingList->user->phone_number}.",
            [
                'in_app_saved' => true,
                'whatsapp_status' => 'sent',
                'whatsapp_delivered' => true,
            ]
        );
    }

    public function notifyAll(Request $request): JsonResponse
    {
        $request->validate([
            'property_id' => 'nullable|string|exists:properties,id',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        $query = WaitingList::with(['user', 'property'])
            ->where('status', WaitingListStatus::WAITING);

        if ($propertyId = $request->input('property_id')) {
            $query->where('property_id', $propertyId);
        }

        $waitingLists = $query->get();

        if ($waitingLists->isEmpty()) {
            return ApiResponse::error('Tidak ada pendaftar dengan status menunggu pada antrean yang dipilih.', null, 404);
        }

        $waEnabled = WhatsAppService::isNotificationEnabled('notify_waiting_list');
        $count = 0;
        $waSentCount = 0;
        $waFailedCount = 0;
        $noPhoneCount = 0;
        $lastError = null;

        foreach ($waitingLists as $wl) {
            if ($wl->user) {
                $title = $request->input('title', "Kabar Terkini Antrean Sewa: {$wl->property->name}");
                $message = $request->input('message', "Halo {$wl->user->name}, terdapat kabar terbaru mengenai ketersediaan properti {$wl->property->name} pada daftar tunggu Anda. Kunjungi aplikasi Griya Kinasih untuk mengecek status terbaru.");

                SystemNotification::create([
                    'user_id' => $wl->user->id,
                    'title' => $title,
                    'message' => $message,
                    'type' => NotificationType::WAITING_LIST_UPDATE,
                    'target_audience' => 'single',
                ]);

                $notif = new GeneralNotification($title, $message, 'notify_waiting_list');
                $wl->user->notify($notif);
                $count++;

                if ($waEnabled) {
                    $delivery = $notif->lastDeliveryResult();
                    if (empty($wl->user->phone_number)) {
                        $noPhoneCount++;
                    } elseif (!\App\Notifications\Channels\WhatsAppChannel::wasDelivered($delivery)) {
                        $waFailedCount++;
                        $lastError = is_array($delivery) ? ($delivery['error'] ?? 'Pengiriman ke server OpenWA gagal.') : 'Channel WhatsApp tidak mengembalikan konfirmasi pengiriman.';
                    } else {
                        $waSentCount++;
                    }
                }
            }
        }

        if (!$waEnabled) {
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Broadcast notifikasi waiting list dicatat (WA nonaktif).",
                "Notifikasi in-app dicatat untuk {$count} pendaftar waiting list; pengiriman WhatsApp sedang nonaktif."
            );

            return ApiResponse::success(
                "Pemberitahuan dicatat untuk {$count} pendaftar antrean (notifikasi WhatsApp waiting list sedang nonaktif di Pengaturan).",
                [
                    'in_app_count' => $count,
                    'whatsapp_sent' => 0,
                    'whatsapp_failed' => 0,
                    'whatsapp_status' => 'disabled',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        if ($waFailedCount > 0 && $waSentCount === 0) {
            $reasonSummary = \App\Notifications\Channels\WhatsAppChannel::summarizeFailureReason(['error' => $lastError]);
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Broadcast notifikasi waiting list dicatat (WhatsApp gagal).",
                "Notifikasi in-app tersimpan untuk {$count} pendaftar waiting list, namun pengiriman WhatsApp gagal untuk {$waFailedCount} penerima: {$lastError}"
            );

            return ApiResponse::success(
                "Pemberitahuan tersimpan di notifikasi in-app untuk {$count} pendaftar antrean, namun gagal dikirim via WhatsApp ({$reasonSummary}).",
                [
                    'in_app_count' => $count,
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
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Broadcast notifikasi waiting list terkirim sebagian.",
                "Notifikasi in-app tersimpan untuk {$count} pendaftar; WhatsApp terkirim ke {$waSentCount} penerima dan gagal ke {$waFailedCount} penerima: {$lastError}"
            );

            return ApiResponse::success(
                "Pemberitahuan terkirim via WhatsApp ke {$waSentCount} pendaftar, namun gagal untuk {$waFailedCount} pendaftar ({$reasonSummary}; tersimpan di notifikasi in-app).",
                [
                    'in_app_count' => $count,
                    'whatsapp_sent' => $waSentCount,
                    'whatsapp_failed' => $waFailedCount,
                    'whatsapp_status' => 'partial',
                    'whatsapp_delivered' => false,
                    'whatsapp_error' => $lastError,
                ]
            );
        }

        if ($waSentCount === 0 && $noPhoneCount > 0) {
            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::WAITING_LIST,
                "Broadcast notifikasi waiting list dicatat (tanpa nomor WA).",
                "Notifikasi in-app dicatat untuk {$count} pendaftar waiting list (belum ada nomor WhatsApp terdaftar)."
            );

            return ApiResponse::success(
                "Pemberitahuan dicatat di notifikasi in-app untuk {$count} pendaftar antrean (penerima belum memiliki nomor WhatsApp terdaftar).",
                [
                    'in_app_count' => $count,
                    'whatsapp_sent' => 0,
                    'whatsapp_failed' => 0,
                    'whatsapp_status' => 'no_phone',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Broadcast notifikasi waiting list dikirim.",
            "Admin mengirimkan pemberitahuan massal via WhatsApp ke {$waSentCount} pendaftar waiting list."
        );

        return ApiResponse::success(
            "Pemberitahuan berhasil dikirimkan via WhatsApp ke {$waSentCount} pendaftar antrean.",
            [
                'in_app_count' => $count,
                'whatsapp_sent' => $waSentCount,
                'whatsapp_failed' => 0,
                'whatsapp_status' => 'sent',
                'whatsapp_delivered' => true,
            ]
        );
    }
}
