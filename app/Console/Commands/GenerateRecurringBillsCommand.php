<?php

namespace App\Console\Commands;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\NotificationType;
use App\Enums\PropertyDuration;
use App\Enums\RentalStatus;
use App\Helpers\GeneralNotification;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Rental;
use App\Models\SystemNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateRecurringBillsCommand extends Command
{
    protected $signature = 'bills:generate-recurring';
    protected $description = 'Menerbitkan tagihan sewa periode berikutnya untuk rental aktif.';

    public function handle()
    {
        $this->info('Memeriksa rental aktif yang membutuhkan penerbitan tagihan berikutnya...');

        $rentals = Rental::with(['user', 'property', 'bills'])
            ->where('status', RentalStatus::ACTIVE)
            ->get();

        $generatedCount = 0;

        foreach ($rentals as $rental) {
            $latestBill = $rental->bills()->orderBy('period_end', 'desc')->first();

            // Syarat 1: Tagihan sebelumnya harus sudah LUNAS (PAID)
            if (!$latestBill || $latestBill->status !== BillStatus::PAID) {
                continue;
            }

            // Syarat 2: Masa sewa belum habis (period_end tagihan terakhir < end_date rental)
            if ($latestBill->period_end->greaterThanOrEqualTo($rental->end_date)) {
                continue;
            }

            // Syarat 3: Belum ada tagihan PENDING untuk rental ini
            $hasPendingBill = $rental->bills()->where('status', BillStatus::PENDING)->exists();
            if ($hasPendingBill) {
                continue;
            }

            // Syarat 4: Diterbitkan jika mendekati akhir periode (misal 10 hari sebelum periode berakhir)
            if (Carbon::today()->diffInDays($latestBill->period_end, false) > 10) {
                continue;
            }

            $nextStart = $latestBill->period_end->copy();
            $isAnnual = ($rental->property->duration === PropertyDuration::ANNUAL);
            $nextEnd = $isAnnual ? $nextStart->copy()->addYear() : $nextStart->copy()->addMonth();

            if ($nextEnd->greaterThan($rental->end_date)) {
                $nextEnd = $rental->end_date->copy();
            }

            // Batas waktu pembayaran (jatuh tempo) adalah tanggal mulai periode baru atau min 3 hari ke depan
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

            $generatedCount++;

            ActivityLog::log(
                ActivityType::BILL,
                "Tagihan periode berikutnya berhasil diterbitkan.",
                "Tagihan {$newBill->id} untuk sewaan {$rental->id} ({$rental->property->name}) diterbitkan kepada {$rental->user->name}."
            );

            $notifTitle = "Tagihan Sewa Periode Baru Telah Terbit";
            $notifMessage = "Halo {$rental->user->name}, tagihan sewa berikutnya untuk kamar {$rental->property->name} periode " . $nextStart->translatedFormat('d M Y') . " s/d " . $nextEnd->translatedFormat('d M Y') . " sebesar Rp" . number_format($newBill->amount, 0, ',', '.') . " telah diterbitkan. Silakan lakukan pembayaran sebelum " . $dueDate->translatedFormat('d M Y') . ".";

            SystemNotification::create([
                'user_id' => $rental->user_id,
                'rental_id' => $rental->id,
                'title' => $notifTitle,
                'message' => $notifMessage,
                'type' => NotificationType::PAYMENT_REMINDER,
                'target_audience' => 'single',
            ]);

            $rental->user->notify(new GeneralNotification(
                $notifTitle,
                $notifMessage,
                'notify_bill'
            ));
        }

        $this->info("Selesai. Sebanyak {$generatedCount} tagihan baru berhasil diterbitkan.");
    }
}
