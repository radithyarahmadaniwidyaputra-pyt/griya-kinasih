<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Requests\Report\GetAnnualSummaryRequest;
use App\Http\Resources\Api\ReportStatisticResource;
use App\Http\Resources\Api\ReportAnnualSummaryResource;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function statistics(Request $request): JsonResponse
    {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $thisMonthRevenue = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->sum('amount');

        $totalSuccessfulPayments = Payment::where('status', PaymentStatus::SUCCESS)->count();

        $occupiedProperties = Property::where('occupied_unit', '>', 0)->count();

        $totalProperties = Property::count();

        $data = [
            'this_month_revenue' => (float) $thisMonthRevenue,
            'successful_payments' => $totalSuccessfulPayments,
            'occupied_properties' => $occupiedProperties,
            'total_properties' => $totalProperties,
        ];

        return ApiResponse::success(
            'Data statistik laporan berhasil diambil.', 
            new ReportStatisticResource($data)
        );
    }

    public function annualSummary(GetAnnualSummaryRequest $request): JsonResponse
    {
        $year = $request->query('year');

        $payments = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereYear('created_at', $year)
            ->get(['amount', 'created_at']);

        $summary = [];
        $previousRevenue = null;

        for ($month = 1; $month <= 12; $month++) {
            $monthPayments = $payments->filter(function ($payment) use ($month) {
                return $payment->created_at->month === $month;
            });

            $revenue = $monthPayments->sum('amount');
            $successfulPayments = $monthPayments->count();

            $difference = '-';
            if ($month > 1) {
                $difference = (float) ($revenue - $previousRevenue);
            }

            $summary[] = [
                'month' => $month,
                'month_name' => Carbon::create()->month($month)->translatedFormat('F'),
                'revenue' => (float) $revenue,
                'successful_payments' => $successfulPayments,
                'growth' => $difference,
            ];

            $previousRevenue = $revenue;
        }

        return ApiResponse::success(
            'Ringkasan tahunan berhasil diambil.',
            ReportAnnualSummaryResource::collection($summary)->response()->getData(true)
        );
    }
}
