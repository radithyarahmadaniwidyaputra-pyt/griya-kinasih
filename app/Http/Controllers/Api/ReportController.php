<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\RentalStatus;
use App\Enums\WaitingListStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\GetAnnualSummaryRequest;
use App\Http\Resources\Api\ReportAnnualSummaryResource;
use App\Http\Resources\Api\ReportStatisticResource;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\WaitingList;
use App\Services\BookingExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function statistics(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $now = Carbon::now();
        $year = (int) $request->query('year', $now->year);
        $type = $request->query('type');

        $isCurrentYear = $year === $now->year;
        $targetMonth = $isCurrentYear ? $now->month : 12;

        $baseSuccessQuery = Payment::where('status', PaymentStatus::SUCCESS);
        $baseAllPayQuery = Payment::query();
        $propQuery = Property::query();

        if ($type) {
            $baseSuccessQuery->whereHas('bill.rental.property', fn ($q) => $q->where('type', $type));
            $baseAllPayQuery->whereHas('bill.rental.property', fn ($q) => $q->where('type', $type));
            $propQuery->where('type', $type);
        }

        $thisMonthRevenue = (float) (clone $baseSuccessQuery)
            ->when($isCurrentYear, fn ($q) => $q->whereMonth('created_at', $targetMonth))
            ->whereYear('created_at', $year)
            ->sum('amount');

        $prevStart = $isCurrentYear
            ? $now->copy()->startOfMonth()->subMonth()
            : Carbon::create($year - 1, 1, 1);
        $prevEnd = $isCurrentYear
            ? $prevStart->copy()->endOfMonth()
            : Carbon::create($year - 1, 12, 31)->endOfDay();

        $prevRevenue = (float) (clone $baseSuccessQuery)
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->sum('amount');

        if ($prevRevenue > 0) {
            $revenueGrowthPercent = round((($thisMonthRevenue - $prevRevenue) / $prevRevenue) * 100, 1);
        } elseif ($thisMonthRevenue > 0) {
            $revenueGrowthPercent = 100.0;
        } else {
            $revenueGrowthPercent = 0.0;
        }

        $totalPayments = (clone $baseAllPayQuery)->whereYear('created_at', $year)->count();
        $totalSuccessfulPayments = (clone $baseSuccessQuery)->whereYear('created_at', $year)->count();
        $paymentSuccessRate = $totalPayments > 0 ? round(($totalSuccessfulPayments / $totalPayments) * 100, 1) : 0.0;

        $activeTenants = Rental::where('status', RentalStatus::ACTIVE)
            ->when($type, fn ($q) => $q->whereHas('property', fn ($qp) => $qp->where('type', $type)))
            ->count();

        $pendingBills = Bill::whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE])
            ->when($type, fn ($q) => $q->whereHas('rental.property', fn ($qp) => $qp->where('type', $type)))
            ->count();

        $occupiedProperties = (clone $propQuery)->where('occupied_unit', '>', 0)->count();
        $totalProperties = (clone $propQuery)->count();

        $totalUnits = (int) (clone $propQuery)->sum('unit');
        $occupiedUnits = (int) (clone $propQuery)->sum('occupied_unit');
        $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0.0;

        $availableProperties = (clone $propQuery)
            ->where('status', '!=', PropertyStatus::MAINTENANCE)
            ->whereColumn('occupied_unit', '<', 'unit')
            ->count();

        $waitingListCount = WaitingList::where('status', WaitingListStatus::WAITING)->count();
        $upcomingDueBills = Bill::where('status', BillStatus::PENDING)
            ->whereBetween('due_date', [Carbon::today(), Carbon::today()->addDays(3)])
            ->count();
        $expiringRentals = Rental::where('status', RentalStatus::ACTIVE)
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays(7)])
            ->count();

        $last6Months = [];
        for ($i = 5; $i >= 0; $i--) {
            $mDate = $now->copy()->startOfMonth()->subMonths($i);
            $mRevenue = (float) (clone $baseSuccessQuery)
                ->whereYear('created_at', $mDate->year)
                ->whereMonth('created_at', $mDate->month)
                ->sum('amount');
            $last6Months[] = [
                'year' => $mDate->year,
                'month' => $mDate->month,
                'month_name' => $mDate->translatedFormat('F'),
                'revenue' => $mRevenue,
            ];
        }

        $data = [
            'this_month_revenue' => $thisMonthRevenue,
            'revenue_growth_percent' => $revenueGrowthPercent,
            'successful_payments' => $totalSuccessfulPayments,
            'active_tenants' => $activeTenants,
            'pending_bills' => $pendingBills,
            'available_properties' => $availableProperties,
            'waiting_list_count' => $waitingListCount,
            'upcoming_due_bills' => $upcomingDueBills,
            'expiring_rentals' => $expiringRentals,
            'occupied_properties' => $occupiedProperties,
            'total_properties' => $totalProperties,
            'total_units' => $totalUnits,
            'occupied_units' => $occupiedUnits,
            'occupancy_rate' => $occupancyRate,
            'payment_success_rate' => $paymentSuccessRate,
            'last_6_months' => $last6Months,
        ];

        return ApiResponse::success(
            'Data statistik laporan berhasil diambil.',
            new ReportStatisticResource($data)
        );
    }

    public function annualSummary(GetAnnualSummaryRequest $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $year = $request->query('year', Carbon::now()->year);
        $type = $request->query('type');

        $query = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereYear('payments.created_at', $year);

        if ($type) {
            $query->whereHas('bill.rental.property', function ($q) use ($type) {
                $q->where('type', $type);
            });
        }

        $payments = $query->get(['amount', 'created_at']);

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
                'month_name' => Carbon::create((int) $year, $month, 1)->translatedFormat('F'),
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

    public function exportCsv(Request $request)
    {
        BookingExpiryService::processExpiredBookings();

        $year = (int) $request->query('year', Carbon::now()->year);
        $type = $request->query('type');

        $query = Payment::where('status', PaymentStatus::SUCCESS)
            ->whereYear('payments.created_at', $year);

        $allPaymentsQuery = Payment::whereYear('payments.created_at', $year);
        $propQuery = Property::query();

        if ($type) {
            $query->whereHas('bill.rental.property', fn ($q) => $q->where('type', $type));
            $allPaymentsQuery->whereHas('bill.rental.property', fn ($q) => $q->where('type', $type));
            $propQuery->where('type', $type);
        }

        $payments = $query->get(['amount', 'created_at']);
        $totalPaymentsCount = $allPaymentsQuery->count();
        $successPaymentsCount = $payments->count();
        $successRate = $totalPaymentsCount > 0 ? round(($successPaymentsCount / $totalPaymentsCount) * 100, 1) : 0.0;
        $totalUnits = (int) $propQuery->sum('unit');
        $occupiedUnits = (int) $propQuery->sum('occupied_unit');
        $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0.0;

        $filename = "laporan-keuangan-{$year}" . ($type ? "-{$type}" : '') . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($payments, $year, $type, $successRate, $occupancyRate, $occupiedUnits, $totalUnits) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 for Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Tahun',
                'No Bulan',
                'Nama Bulan',
                'Kategori',
                'Jumlah Transaksi Berhasil',
                'Total Pendapatan (Rp)',
                'Pertumbuhan (Rp)',
            ], ';');

            $previousRevenue = null;
            $totalRev = 0.0;

            for ($month = 1; $month <= 12; $month++) {
                $monthPayments = $payments->filter(function ($payment) use ($month) {
                    return $payment->created_at->month === $month;
                });

                $revenue = (float) $monthPayments->sum('amount');
                $totalRev += $revenue;
                $count = $monthPayments->count();
                $growth = ($month > 1 && $previousRevenue !== null) ? ($revenue - $previousRevenue) : 0;

                fputcsv($handle, [
                    $year,
                    $month,
                    Carbon::create((int) $year, $month, 1)->translatedFormat('F'),
                    $type ? strtoupper($type) : 'SEMUA',
                    $count,
                    $revenue,
                    $growth,
                ], ';');

                $previousRevenue = $revenue;
            }

            fputcsv($handle, [], ';');
            fputcsv($handle, ['Ringkasan KPI', 'Nilai'], ';');
            fputcsv($handle, ['Total Pendapatan Tahun ' . $year, $totalRev], ';');
            fputcsv($handle, ['Success Rate Pembayaran (%)', $successRate . '%'], ';');
            fputcsv($handle, ['Okupansi Unit (%)', $occupancyRate . "% ({$occupiedUnits}/{$totalUnits} unit)"], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
