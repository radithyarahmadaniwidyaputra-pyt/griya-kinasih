<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\StoreBillRequest;
use App\Http\Requests\Bill\UpdateBillRequest;
use App\Http\Resources\Api\BillResource;
use App\Models\Bill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\Role;

class BillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Bill::with(['rental.user', 'rental.property']);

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
        $bill->load('rental');

        if ($request->user()->role !== \App\Enums\Role::ADMIN && $bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return ApiResponse::success(
            'Detail tagihan berhasil diambil.',
            new BillResource($bill->load(['rental.user', 'rental.property']))
        );
    }

}
