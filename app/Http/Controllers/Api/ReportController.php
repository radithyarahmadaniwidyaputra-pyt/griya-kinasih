<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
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

        $totalPayments = Payment::count();
        $totalSuccessfulPayments = Payment::where('status', PaymentStatus::SUCCESS)->count();
        $paymentSuccessRate = $totalPayments > 0 ? round(($totalSuccessfulPayments / $totalPayments) * 100, 1) : 0;

        $activeTenants = Rental::where('status', RentalStatus::ACTIVE)->count();
        $pendingBills = Bill::where('status', BillStatus::PENDING)->count();

        $occupiedProperties = Property::where('occupied_unit', '>', 0)->count();
        $totalProperties = Property::count();

        $totalUnits = (int) Property::sum('unit');
        $occupiedUnits = (int) Property::sum('occupied_unit');
        $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0;

        $availableProperties = Property::whereColumn('occupied_unit', '<', 'unit')->count();
        $waitingListCount = \App\Models\WaitingList::where('status', \App\Enums\WaitingListStatus::WAITING)->count();
        $upcomingDueBills = Bill::where('status', BillStatus::PENDING)
            ->whereBetween('due_date', [Carbon::today(), Carbon::today()->addDays(3)])
            ->count();
        $expiringRentals = Rental::where('status', RentalStatus::ACTIVE)
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays(7)])
            ->count();

        $data = [
            'this_month_revenue' => (float) $thisMonthRevenue,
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
        ];

        return ApiResponse::success(
            'Data statistik laporan berhasil diambil.', 
            new ReportStatisticResource($data)
        );
    }

    public function annualSummary(GetAnnualSummaryRequest $request): JsonResponse
    {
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

        $filename = "laporan-keuangan-{$year}" . ($type ? "-{$type}" : '') . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($payments, $year, $type) {
            $handle = fopen('php://output', 'w');
            
            // BOM UTF-8 for Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Tahun',
                'No Bulan',
                'Nama Bulan',
                'Kategori',
                'Jumlah Transaksi Berhasil',
                'Total Pendapatan (Rp)',
                'Pertumbuhan (Rp)'
            ], ';');

            $previousRevenue = null;

            for ($month = 1; $month <= 12; $month++) {
                $monthPayments = $payments->filter(function ($payment) use ($month) {
                    return $payment->created_at->month === $month;
                });

                $revenue = (float) $monthPayments->sum('amount');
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

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
