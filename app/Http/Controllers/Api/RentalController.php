<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Enums\NotificationType;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rental\StoreRentalRequest;
use App\Http\Requests\Rental\UpdateRentalRequest;
use App\Http\Requests\Rental\TerminateRentalRequest;
use App\Http\Resources\Api\RentalResource;
use App\Models\Property;
use App\Models\Rental;
use App\Models\SystemNotification;
use App\Services\BookingExpiryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use App\Helpers\ApiResponse;
use App\Models\Bill;
use App\Enums\BillStatus;
use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Helpers\GeneralNotification;

class RentalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $query = Rental::with(['user', 'property.images', 'bills.payments']);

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

        $rentals = $query->latest()->paginate($request->query('per_page', 10));
        
        return ApiResponse::success(
            'Data rental berhasil diambil.',
            RentalResource::collection($rentals)->response()->getData(true)
        );
    }

    public function store(StoreRentalRequest $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        BookingExpiryService::processExpiredWaitingLists($request->property_id);

        if ($request->user()->role === Role::USER && !$request->user()->isWhatsappVerified()) {
            return ApiResponse::error('Silakan verifikasi nomor WhatsApp Anda terlebih dahulu sebelum melakukan pemesanan.', null, 403);
        }

        $durationCount = (int) ($request->input('duration_count') ?? 1);
        $startDate = Carbon::parse($request->start_date);

        $result = DB::transaction(function () use ($request, $durationCount, $startDate) {
            $property = Property::lockForUpdate()->findOrFail($request->property_id);

            if ($property->status === PropertyStatus::MAINTENANCE) {
                return ['error' => ApiResponse::error('Properti ini sedang dalam pemeriksaan/perbaikan.', null, 400)];
            }

            $actualOccupied = Rental::where('property_id', $property->id)
                ->whereIn('status', [RentalStatus::PAYMENT, RentalStatus::PENDING, RentalStatus::ACTIVE])
                ->count();
            $effectiveOccupied = max((int) $property->occupied_unit, $actualOccupied);

            if ($property->status === PropertyStatus::FULL || $effectiveOccupied >= (int) $property->unit) {
                if ((int) $property->occupied_unit !== $effectiveOccupied || $property->status !== PropertyStatus::FULL) {
                    $property->update([
                        'occupied_unit' => min((int) $property->unit, $effectiveOccupied),
                        'status' => PropertyStatus::FULL,
                    ]);
                }
                return ['error' => ApiResponse::error('Properti ini sudah penuh / tidak tersedia.', null, 400)];
            }

            $now = Carbon::now();
            $userActiveOffer = \App\Models\WaitingList::where('property_id', $property->id)
                ->where('user_id', $request->user()->id)
                ->where('status', \App\Enums\WaitingListStatus::OFFERED)
                ->where(function ($q) use ($now) {
                    $q->whereNull('confirmation_deadline_at')
                      ->orWhere('confirmation_deadline_at', '>=', $now);
                })
                ->lockForUpdate()
                ->first();

            $otherActiveOffersCount = \App\Models\WaitingList::where('property_id', $property->id)
                ->where('user_id', '!=', $request->user()->id)
                ->where('status', \App\Enums\WaitingListStatus::OFFERED)
                ->where(function ($q) use ($now) {
                    $q->whereNull('confirmation_deadline_at')
                      ->orWhere('confirmation_deadline_at', '>=', $now);
                })
                ->count();

            if (($effectiveOccupied + $otherActiveOffersCount) >= (int) $property->unit) {
                return [
                    'error' => ApiResponse::error(
                        'Unit yang tersedia sedang ditawarkan kepada pengantre Waiting List (FIFO). Silakan mendaftar ke Waiting List.',
                        null,
                        400
                    ),
                ];
            }

            $endDate = $startDate->copy();
            if ($property->duration === PropertyDuration::ANNUAL) {
                $endDate->addYears($durationCount);
                $firstPeriodEnd = $startDate->copy()->addYear();
            } else {
                $endDate->addMonths($durationCount);
                $firstPeriodEnd = $startDate->copy()->addMonth();
            }

            $rental = Rental::create([
                'user_id' => $request->user()->id,
                'property_id' => $property->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'duration_count' => $durationCount,
                'status' => RentalStatus::PAYMENT,
            ]);

            Bill::create([
                'rental_id' => $rental->id,
                'amount' => $property->price,
                'due_date' => Carbon::now()->addHours(24),
                'period_start' => $startDate,
                'period_end' => $firstPeriodEnd,
                'status' => BillStatus::PENDING,
            ]);

            $newOccupied = min((int) $property->unit, $effectiveOccupied + 1);
            $property->update([
                'occupied_unit' => $newOccupied,
                'status' => ($newOccupied >= (int) $property->unit)
                    ? PropertyStatus::FULL
                    : PropertyStatus::AVAILABLE,
            ]);
            $property->refresh();

            if ($userActiveOffer) {
                $userActiveOffer->update(['status' => \App\Enums\WaitingListStatus::CONFIRMED]);
            }

            SystemNotification::create([
                'user_id' => $request->user()->id,
                'rental_id' => $rental->id,
                'title' => 'Booking Menunggu Pembayaran',
                'message' => "Booking {$property->name} berhasil dibuat. Selesaikan pembayaran dalam 1x24 jam.",
                'type' => NotificationType::RENTAL_UPDATE,
                'target_audience' => 'single',
            ]);

            return ['rental' => $rental, 'property' => $property];
        });

        if (isset($result['error'])) {
            return $result['error'];
        }

        $rental = $result['rental'];
        $property = $result['property'];

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::RENTAL,
            "Pengguna berhasil melakukan pemesanan rental.",
            "{$request->user()->name} memesan properti {$property->name}."
        );

        $request->user()->notify(new GeneralNotification(
            "Pemesanan Kamar Berhasil - Lanjut ke Pembayaran",
            "Halo {$request->user()->name}, pemesanan kamar {$property->name} telah sukses dicatat! Tagihan pertama Anda telah dibuat. Silakan lunasi dalam waktu 1x24 jam untuk mengamankan pesanan Anda.",
            'notify_payment'
        ));

        return ApiResponse::success(
            'Rental berhasil ditambahkan.',
            new RentalResource($rental->load(['user', 'property.images', 'bills'])),
            201
        );
    }

    public function show(Request $request, Rental $rental): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        $rental->refresh();

        if ($request->user()->role !== \App\Enums\Role::ADMIN && $rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        return ApiResponse::success(
            'Detail rental berhasil diambil.',
            new RentalResource($rental->load(['user', 'property.images', 'bills.payments']))
        );
    }

    public function generateNextBill(Request $request, Rental $rental): JsonResponse
    {
        if ($request->user()->role !== Role::ADMIN && $rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if ($rental->status !== RentalStatus::ACTIVE) {
            return ApiResponse::error('Tagihan berikutnya hanya dapat diterbitkan untuk sewaan yang berstatus AKTIF.', null, 400);
        }

        $pendingBill = $rental->bills()->where('status', BillStatus::PENDING)->latest('period_end')->first();
        if ($pendingBill) {
            return ApiResponse::success(
                'Tagihan berikutnya sudah tersedia dan belum dibayar.',
                new \App\Http\Resources\Api\BillResource($pendingBill->load(['rental.user', 'rental.property']))
            );
        }

        $latestBill = $rental->bills()->orderBy('period_end', 'desc')->first();

        if ($latestBill && $latestBill->status !== BillStatus::PAID) {
            return ApiResponse::error('Tagihan periode sebelumnya belum diselesaikan.', null, 400);
        }

        if ($latestBill && $latestBill->period_end->greaterThanOrEqualTo($rental->end_date)) {
            return ApiResponse::error('Semua tagihan untuk masa sewa ini sudah terbit hingga akhir masa kontrak.', null, 400);
        }

        $nextStart = $latestBill ? $latestBill->period_end->copy() : Carbon::parse($rental->start_date);
        $isAnnual = ($rental->property->duration === PropertyDuration::ANNUAL);
        $nextEnd = $isAnnual ? $nextStart->copy()->addYear() : $nextStart->copy()->addMonth();

        if ($nextEnd->greaterThan($rental->end_date)) {
            $nextEnd = $rental->end_date->copy();
        }

        $dueDate = $nextStart->copy();
        if ($dueDate->isPast() || Carbon::today()->diffInDays($dueDate, false) < 3) {
            $dueDate = Carbon::today()->addDays(3);
        }

        $newBill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => $rental->property->price,
            'due_date' => $dueDate,
            'period_start' => $nextStart,
            'period_end' => $nextEnd,
            'status' => BillStatus::PENDING,
        ]);

        \App\Models\ActivityLog::log(
            ActivityType::BILL,
            "Tagihan periode berikutnya berhasil dibuat.",
            "Tagihan {$newBill->id} dibuat untuk rental {$rental->id}."
        );

        $notifTitle = "Tagihan Sewa Baru Diterbitkan";
        $notifMsg = "Halo {$rental->user->name}, tagihan sewa berikutnya untuk kamar {$rental->property->name} periode " . $nextStart->translatedFormat('d M Y') . " s/d " . $nextEnd->translatedFormat('d M Y') . " sebesar Rp" . number_format($newBill->amount, 0, ',', '.') . " telah siap untuk dibayar. Batas pembayaran: " . $dueDate->translatedFormat('d M Y') . ".";

        SystemNotification::create([
            'user_id' => $rental->user_id,
            'rental_id' => $rental->id,
            'title' => $notifTitle,
            'message' => $notifMsg,
            'type' => NotificationType::PAYMENT_REMINDER,
            'target_audience' => 'single',
        ]);

        $rental->user->notify(new GeneralNotification(
            $notifTitle,
            $notifMsg,
            'notify_bill'
        ));

        return ApiResponse::success(
            'Tagihan periode berikutnya berhasil diterbitkan.',
            new \App\Http\Resources\Api\BillResource($newBill->load(['rental.user', 'rental.property'])),
            201
        );
    }

    public function terminate(TerminateRentalRequest $request, Rental $rental): JsonResponse
    {
        if (in_array($rental->status, [RentalStatus::COMPLETED, RentalStatus::CANCELLED, RentalStatus::TERMINATED])) {
            return ApiResponse::error('Sewaan ini sudah tidak aktif atau sudah selesai.', null, 400);
        }

        $rental->load(['user', 'property']);
        $reason = $request->input('reason');
        $inspectUnit = $request->boolean('inspect_unit', true);

        $rental->update([
            'status' => RentalStatus::TERMINATED,
            'termination_reason' => $reason,
            'terminated_at' => Carbon::now(),
        ]);

        $rental->bills()->where('status', BillStatus::PENDING)->update(['status' => BillStatus::CANCELLED]);

        if ($rental->property->occupied_unit > 0) {
            $rental->property->decrement('occupied_unit');
        }

        if ($inspectUnit) {
            $rental->property->update(['status' => PropertyStatus::MAINTENANCE]);
        } else {
            $rental->property->refresh();
            if ($rental->property->occupied_unit < $rental->property->unit && $rental->property->status === PropertyStatus::FULL) {
                $rental->property->update(['status' => PropertyStatus::AVAILABLE]);
            }
        }

        \App\Models\ActivityLog::log(
            ActivityType::RENTAL,
            "Admin menghentikan sewaan.",
            Str::limit("Sewaan {$rental->id} milik {$rental->user->name} dihentikan oleh Admin. Alasan: {$reason}.", 240)
        );

        SystemNotification::create([
            'user_id' => $rental->user_id,
            'rental_id' => $rental->id,
            'title' => 'Sewaan Dihentikan Oleh Pengelola',
            'message' => "Sewaan {$rental->property->name} telah dihentikan. Alasan: {$reason}.",
            'type' => NotificationType::RENTAL_UPDATE,
            'target_audience' => 'single',
        ]);

        $rental->user->notify(new GeneralNotification(
            "Pemberitahuan Penghentian Sewaan",
            "Halo {$rental->user->name}, mohon maaf penyewaan Anda untuk properti {$rental->property->name} telah dihentikan oleh pengelola. Alasan penghentian: \"{$reason}\". Silakan hubungi pengelola jika ada pertanyaan.",
            'notify_rental_expiry'
        ));

        return ApiResponse::success(
            'Sewaan berhasil dihentikan.',
            new RentalResource($rental->fresh(['user', 'property', 'bills']))
        );
    }

    public function cancel(Request $request, Rental $rental): JsonResponse
    {
        if ($request->user()->role !== Role::ADMIN && $rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses ke data sewaan ini.', null, 403);
        }

        if ($rental->status !== RentalStatus::PAYMENT) {
            return ApiResponse::error('Pembatalan pemesanan mandiri hanya dapat dilakukan saat status masih menunggu pembayaran.', null, 400);
        }

        $rental->load(['user', 'property']);

        $rental->update([
            'status' => RentalStatus::CANCELLED,
        ]);

        $rental->bills()->where('status', BillStatus::PENDING)->update(['status' => BillStatus::CANCELLED]);

        if ($rental->property && $rental->property->occupied_unit > 0) {
            $rental->property->decrement('occupied_unit');
            $rental->property->refresh();
            if ($rental->property->occupied_unit < $rental->property->unit && $rental->property->status !== PropertyStatus::MAINTENANCE) {
                $rental->property->update(['status' => PropertyStatus::AVAILABLE]);
            }
        }

        // Tawarkan ke antrean waiting list berikutnya jika ada
        $nextInLine = \App\Models\WaitingList::with('user')
            ->where('property_id', $rental->property_id)
            ->where('status', \App\Enums\WaitingListStatus::WAITING)
            ->oldest()
            ->first();

        if ($nextInLine) {
            $offerDeadline = Carbon::now()->addHours(24);
            $nextInLine->update([
                'status' => \App\Enums\WaitingListStatus::OFFERED,
                'offered_at' => Carbon::now(),
                'confirmation_deadline_at' => $offerDeadline,
            ]);

            $offerMsg = "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$rental->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . $offerDeadline->translatedFormat('d F Y H:i') . ".";
            SystemNotification::create([
                'user_id' => $nextInLine->user->id,
                'title' => 'Kabar Baik! Kamar Tersedia',
                'message' => $offerMsg,
                'type' => NotificationType::WAITING_LIST_UPDATE,
                'target_audience' => 'single',
            ]);

            $nextInLine->user->notify(new GeneralNotification(
                "Kabar Baik! Kamar Tersedia",
                $offerMsg,
                'notify_waiting_list'
            ));
        }

        \App\Models\ActivityLog::log(
            ActivityType::RENTAL,
            "Pemesanan rental dibatalkan oleh pengguna.",
            "{$request->user()->name} membatalkan pemesanan rental {$rental->id} ({$rental->property->name}) sebelum melakukan pembayaran."
        );

        $request->user()->notify(new GeneralNotification(
            "Pemesanan Kamar Dibatalkan",
            "Halo {$request->user()->name}, pemesanan Anda untuk properti {$rental->property->name} telah berhasil dibatalkan. Anda dapat melakukan pemesanan ulang kapan saja.",
            'notify_rental_expiry'
        ));

        return ApiResponse::success(
            'Pemesanan sewa berhasil dibatalkan.',
            new RentalResource($rental->fresh(['user', 'property', 'bills']))
        );
    }
}
