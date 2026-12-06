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

        if ($request->user()->role === Role::USER && !$request->user()->isWhatsappVerified()) {
            return ApiResponse::error('Silakan verifikasi nomor WhatsApp Anda terlebih dahulu sebelum mendaftar waiting list.', null, 403);
        }

        $property = \App\Models\Property::findOrFail($request->property_id);

        if ($property->occupied_unit < $property->unit) {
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
        $waitingList->update($request->validated());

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

        $waitingList->update([
            'status' => WaitingListStatus::CANCELLED,
        ]);

        if ($wasOffered) {
            $nextInLine = WaitingList::with('user')
                ->where('property_id', $waitingList->property_id)
                ->where('status', WaitingListStatus::WAITING)
                ->oldest()
                ->first();

            if ($nextInLine) {
                $nextInLine->update([
                    'status' => WaitingListStatus::OFFERED,
                    'offered_at' => Carbon::now(),
                    'confirmation_deadline_at' => Carbon::now()->addHours(24),
                ]);

                $nextInLine->user->notify(new GeneralNotification(
                    "Kabar Baik! Kamar Tersedia",
                    "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$waitingList->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . ".",
                    'notify_waiting_list'
                ));
            }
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

        if ($waitingList->confirmation_deadline_at < Carbon::now()) {
            return ApiResponse::error('Batas waktu konfirmasi telah habis.', null, 400);
        }

        $maxStartDate = Carbon::today()->addDays(7)->toDateString();
        $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today', "before_or_equal:{$maxStartDate}"],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Tanggal mulai sewa maksimal adalah H+7 (7 hari dari hari ini).',
        ]);

        $property = $waitingList->property;

        if ($property->occupied_unit >= $property->unit) {
            return ApiResponse::error('Maaf, properti sudah diambil orang lain atau penuh kembali.', null, 400);
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = $startDate->copy();

        if ($property->duration === PropertyDuration::ANNUAL) {
            $endDate->addYear();
        } else {
            $endDate->addMonth();
        }

        $rental = \App\Models\Rental::create([
            'user_id' => $waitingList->user_id,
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

        $property->increment('occupied_unit');
        $property->refresh();
        if ($property->occupied_unit >= $property->unit && $property->status !== PropertyStatus::MAINTENANCE) {
            $property->update(['status' => PropertyStatus::FULL]);
        }

        $waitingList->update(['status' => WaitingListStatus::CONFIRMED]);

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

        $waitingList->user->notify(new GeneralNotification($title, $message, 'notify_waiting_list'));

        $contactTarget = $waitingList->user->phone_number ?: $waitingList->user->name;
        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Pemberitahuan manual waiting list dikirim.",
            "Admin mengirimkan pemberitahuan via WhatsApp ke {$waitingList->user->name} ({$contactTarget}) untuk antrean properti {$waitingList->property->name}."
        );

        if (!WhatsAppService::isNotificationEnabled('notify_waiting_list')) {
            return ApiResponse::success("Pemberitahuan antrean dicatat di notifikasi sistem (notifikasi WhatsApp waiting list sedang nonaktif di Pengaturan).");
        }

        if (empty($waitingList->user->phone_number)) {
            return ApiResponse::success("Pemberitahuan antrean dicatat di notifikasi sistem (pengguna belum memiliki nomor WhatsApp terdaftar).");
        }

        return ApiResponse::success("Pemberitahuan antrean berhasil dikirimkan via WhatsApp ke {$waitingList->user->phone_number}.");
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

        $count = 0;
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

                $wl->user->notify(new GeneralNotification($title, $message, 'notify_waiting_list'));
                $count++;
            }
        }

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Broadcast notifikasi waiting list dikirim.",
            "Admin mengirimkan pemberitahuan massal via WhatsApp ke {$count} pendaftar waiting list."
        );

        if (!WhatsAppService::isNotificationEnabled('notify_waiting_list')) {
            return ApiResponse::success("Pemberitahuan dicatat untuk {$count} pendaftar antrean (notifikasi WhatsApp waiting list sedang nonaktif di Pengaturan).");
        }

        return ApiResponse::success("Pemberitahuan berhasil dikirimkan via WhatsApp ke {$count} pendaftar antrean.");
    }
}
