<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\NotificationType;
use App\Enums\Role;
use App\Helpers\ApiResponse;
use App\Helpers\GeneralNotification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\StoreBillRequest;
use App\Http\Requests\Bill\UpdateBillRequest;
use App\Http\Resources\Api\BillResource;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\SystemNotification;
use App\Services\BookingExpiryService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $query = Bill::with(['rental.user', 'rental.property.images', 'payments']);

        if ($request->user()->role !== Role::ADMIN) {
            $query->whereHas('rental', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });
        }

        if ($search = $request->query('search')) {
            $query->whereHas('rental', function ($q) use ($search) {
                $q->whereHas('user', function ($qUser) use ($search) {
                    $qUser->where('name', 'like', "%{$search}%")
                          ->orWhere('phone_number', 'like', "%{$search}%");
                })->orWhereHas('property', function ($qProperty) use ($search) {
                    $qProperty->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($month = $request->query('month')) {
            $query->whereMonth('period_start', $month);
        }

        if ($year = $request->query('year')) {
            $query->whereYear('period_start', $year);
        }

        $bills = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data tagihan berhasil diambil.',
            BillResource::collection($bills)->response()->getData(true)
        );
    }

    public function show(Request $request, Bill $bill): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        $bill->refresh();
        $bill->load('rental');

        if ($request->user()->role !== Role::ADMIN && $bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        return ApiResponse::success(
            'Detail tagihan berhasil diambil.',
            new BillResource($bill->load(['rental.user', 'rental.property.images', 'payments']))
        );
    }

    public function remind(Bill $bill): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        $bill->refresh();
        $bill->load(['rental.user', 'rental.property']);

        if ($bill->status === BillStatus::PAID) {
            return ApiResponse::error('Tagihan ini sudah lunas, pengingat tidak dapat dikirimkan.', null, 400);
        }
        if ($bill->status === BillStatus::CANCELLED) {
            return ApiResponse::error('Tagihan yang sudah dibatalkan tidak dapat dikirimi pengingat.', null, 400);
        }

        $user = $bill->rental?->user;
        if (!$user) {
            return ApiResponse::error('Penyewa untuk tagihan ini tidak ditemukan.', null, 404);
        }

        $propertyName = $bill->rental->property?->name ?? 'Properti Griya Kinasih';
        $amountFormatted = 'Rp ' . number_format((float) $bill->amount, 0, ',', '.');
        $dueDate = Carbon::parse($bill->due_date)->translatedFormat('d F Y');
        $periodStart = Carbon::parse($bill->period_start)->format('d/m/Y');
        $periodEnd = Carbon::parse($bill->period_end)->format('d/m/Y');

        $title = "Pengingat Pembayaran Tagihan: {$bill->id}";
        $message = "Halo {$user->name}, ini adalah pengingat untuk pembayaran tagihan sewa {$propertyName} (Periode: {$periodStart} - {$periodEnd}) sebesar {$amountFormatted} dengan batas waktu pembayaran {$dueDate}. Silakan segera lakukan pembayaran melalui aplikasi.";

        SystemNotification::create([
            'user_id' => $user->id,
            'rental_id' => $bill->rental_id,
            'title' => $title,
            'message' => $message,
            'type' => NotificationType::PAYMENT_REMINDER,
            'target_audience' => 'single',
        ]);

        $notif = new GeneralNotification($title, $message, 'notify_bill');
        $user->notify($notif);

        $contactTarget = $user->phone_number ?: $user->name;

        if (!WhatsAppService::isNotificationEnabled('notify_bill')) {
            ActivityLog::log(
                ActivityType::BILL,
                "Pengingat tagihan dicatat (WA nonaktif).",
                "Notifikasi in-app pengingat tagihan {$bill->id} dicatat untuk {$user->name} ({$contactTarget}); pengiriman WhatsApp sedang nonaktif."
            );

            return ApiResponse::success(
                "Pengingat tagihan {$bill->id} dicatat di notifikasi sistem (notifikasi WhatsApp tagihan sedang nonaktif di Pengaturan).",
                [
                    'in_app_saved' => true,
                    'whatsapp_status' => 'disabled',
                    'whatsapp_delivered' => false,
                ]
            );
        }

        if (empty($user->phone_number)) {
            ActivityLog::log(
                ActivityType::BILL,
                "Pengingat tagihan dicatat (tanpa nomor WA).",
                "Notifikasi in-app pengingat tagihan {$bill->id} dicatat untuk {$user->name} (belum memiliki nomor WhatsApp terdaftar)."
            );

            return ApiResponse::success(
                "Pengingat tagihan {$bill->id} dicatat di notifikasi sistem (penyewa belum memiliki nomor WhatsApp terdaftar).",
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
            ActivityLog::log(
                ActivityType::BILL,
                "Pengingat tagihan dicatat (pengiriman WhatsApp gagal).",
                "Notifikasi in-app tagihan {$bill->id} untuk {$user->name} ({$contactTarget}) tersimpan, namun pengiriman WhatsApp gagal: {$errDetail}"
            );

            return ApiResponse::success(
                "Pengingat tagihan {$bill->id} tersimpan di notifikasi in-app, namun gagal dikirim via WhatsApp ({$reasonSummary}).",
                [
                    'in_app_saved' => true,
                    'whatsapp_status' => 'failed',
                    'whatsapp_delivered' => false,
                    'whatsapp_error' => $errDetail,
                ]
            );
        }

        ActivityLog::log(
            ActivityType::BILL,
            "Pengingat tagihan dikirim.",
            "Admin mengirimkan pengingat pembayaran tagihan {$bill->id} via WhatsApp ke penyewa {$user->name} ({$contactTarget})."
        );

        return ApiResponse::success(
            "Pengingat pembayaran tagihan {$bill->id} berhasil dikirimkan via WhatsApp ke {$user->phone_number}.",
            [
                'in_app_saved' => true,
                'whatsapp_status' => 'sent',
                'whatsapp_delivered' => true,
            ]
        );
    }
}
