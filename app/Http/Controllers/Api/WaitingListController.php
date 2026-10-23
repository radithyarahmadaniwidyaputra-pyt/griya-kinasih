<?php

namespace App\Http\Controllers\Api;

use App\Enums\WaitingListStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\WaitingList\StoreWaitingListRequest;
use App\Http\Requests\WaitingList\UpdateWaitingListRequest;
use App\Http\Resources\Api\WaitingListResource;
use App\Models\WaitingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\Role;
use App\Helpers\GeneralNotification;
use Carbon\Carbon;

class WaitingListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = WaitingList::with(['user', 'property']);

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
        $property = \App\Models\Property::findOrFail($request->property_id);
        
        if ($property->occupied_unit < $property->unit) {
            return ApiResponse::error('Properti ini masih tersedia, Anda bisa langsung menyewanya tanpa perlu masuk antrean.', 400);
        }

        $waitingList = WaitingList::create([
            'user_id' => $request->user()->id,
            'property_id' => $request->property_id,
            'status' => WaitingListStatus::WAITING,
        ]);

        $waitingList->load('property');

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::WAITING_LIST,
            "Pengguna baru mendaftar waiting list.",
            "{$request->user()->name} masuk ke antrean properti {$waitingList->property->name}."
        );

        return ApiResponse::success(
            'Berhasil masuk ke dalam daftar tunggu.',
            new WaitingListResource($waitingList->load(['user', 'property'])),
            201
        );
    }

    public function show(Request $request, WaitingList $waitingList): JsonResponse
    {
        if ($request->user()->role !== \App\Enums\Role::ADMIN && $waitingList->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return ApiResponse::success(
            'Detail waiting list berhasil diambil.',
            new WaitingListResource($waitingList->load(['user', 'property']))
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
        if ($request->user()->id !== $waitingList->user_id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        $wasOffered = $waitingList->status === WaitingListStatus::OFFERED;

        $waitingList->update([
            'status' => WaitingListStatus::CANCELLED,
        ]);

        if ($wasOffered) {
            $nextInLine = \App\Models\WaitingList::with('user')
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
                    "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$waitingList->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . "."
                ));
            }
        }

        return ApiResponse::success(
            'Daftar tunggu berhasil dibatalkan.',
            new WaitingListResource($waitingList->load(['user', 'property']))
        );
    }

    public function confirm(Request $request, WaitingList $waitingList): JsonResponse
    {
        if ($request->user()->id !== $waitingList->user_id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        if ($waitingList->status !== WaitingListStatus::OFFERED) {
            return ApiResponse::error('Status daftar tunggu tidak valid untuk dikonfirmasi.', 400);
        }

        if ($waitingList->confirmation_deadline_at < \Carbon\Carbon::now()) {
            return ApiResponse::error('Batas waktu konfirmasi telah habis.', 400);
        }

        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
        ]);

        $property = $waitingList->property;

        if ($property->occupied_unit >= $property->unit) {
            return ApiResponse::error('Maaf, properti sudah diambil orang lain atau penuh kembali.', 400);
        }

        $startDate = \Carbon\Carbon::parse($request->start_date);
        $endDate = $startDate->copy();
        
        if ($property->duration === \App\Enums\PropertyDuration::ANNUAL->value) {
            $endDate->addYear();
        } else {
            $endDate->addMonth();
        }

        $rental = \App\Models\Rental::create([
            'user_id' => $waitingList->user_id,
            'property_id' => $property->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => \App\Enums\RentalStatus::PAYMENT,
        ]);

        \App\Models\Bill::create([
            'rental_id' => $rental->id,
            'amount' => $property->price,
            'due_date' => \Carbon\Carbon::now()->addHours(24),
            'period_start' => $startDate,
            'period_end' => $endDate,
            'status' => \App\Enums\BillStatus::PENDING,
        ]);

        $property->increment('occupied_unit');

        $waitingList->update(['status' => WaitingListStatus::CONFIRMED]);

        $request->user()->notify(new GeneralNotification(
            "Konfirmasi Kamar Berhasil - Lanjut ke Pembayaran",
            "Halo {$request->user()->name}, konfirmasi kamar {$property->name} telah sukses dicatat! Tagihan pertama Anda telah dibuat. Silakan lunasi dalam waktu 1x24 jam untuk mengamankan pesanan Anda."
        ));

        return ApiResponse::success(
            'Penawaran berhasil dikonfirmasi. Silakan lakukan pembayaran.',
            new \App\Http\Resources\Api\RentalResource($rental->load(['user', 'property']))
        );
    }
}
