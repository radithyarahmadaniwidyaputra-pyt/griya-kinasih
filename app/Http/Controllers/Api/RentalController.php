<?php

namespace App\Http\Controllers\Api;

use App\Enums\PropertyDuration;
use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rental\StoreRentalRequest;
use App\Http\Requests\Rental\UpdateRentalRequest;
use App\Http\Resources\Api\RentalResource;
use App\Models\Property;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use App\Helpers\ApiResponse;
use App\Models\Bill;
use App\Enums\BillStatus;
use App\Enums\Role;
use Illuminate\Http\Request;
use App\Helpers\GeneralNotification;

class RentalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Rental::with(['user', 'property']);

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
        $property = Property::findOrFail($request->property_id);
        
        if ($property->occupied_unit >= $property->unit) {
            return ApiResponse::error('Properti ini sudah penuh / tidak tersedia.', 400);
        }
        
        $startDate = Carbon::parse($request->start_date);
        $endDate = $startDate->copy();
        
        if ($property->duration === PropertyDuration::ANNUAL->value) {
            $endDate->addYear();
        } else {
            $endDate->addMonth();
        }

        $rental = Rental::create([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => RentalStatus::PAYMENT,
        ]);

        Bill::create([
            'rental_id' => $rental->id,
            'amount' => $property->price,
            'due_date' => Carbon::now()->addHours(24), // Batas waktu 24 jam
            'period_start' => $startDate,
            'period_end' => $endDate,
            'status' => BillStatus::PENDING,
        ]);

        $property->increment('occupied_unit');

        \App\Models\ActivityLog::log(
            \App\Enums\ActivityType::RENTAL,
            "Pengguna berhasil melakukan pemesanan rental.",
            "{$request->user()->name} memesan properti {$property->name}."
        );

        $request->user()->notify(new GeneralNotification(
            "Pemesanan Kamar Berhasil - Lanjut ke Pembayaran",
            "Halo {$request->user()->name}, pemesanan kamar {$property->name} telah sukses dicatat! Tagihan pertama Anda telah dibuat. Silakan lunasi dalam waktu 1x24 jam untuk mengamankan pesanan Anda."
        ));

        return ApiResponse::success(
            'Rental berhasil ditambahkan.',
            new RentalResource($rental->load(['user', 'property'])),
            201
        );
    }

    public function show(Request $request, Rental $rental): JsonResponse
    {
        if ($request->user()->role !== \App\Enums\Role::ADMIN && $rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return ApiResponse::success(
            'Detail rental berhasil diambil.',
            new RentalResource($rental->load(['user', 'property']))
        );
    }

}
