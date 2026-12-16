<?php

namespace App\Console\Commands;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Services\BookingExpiryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Helpers\GeneralNotification;

class CheckOverdueBillsCommand extends Command
{
    protected $signature = 'bills:check-overdue';
    protected $description = 'Periksa tagihan yang sudah melewati tanggal jatuh tempo dan ubah statusnya menjadi OVERDUE.';

    public function handle()
    {
        $this->info('Memeriksa booking & pembayaran melewati batas 24 jam...');
        $expired = BookingExpiryService::processExpiredBookings();
        $this->info("Auto-expiry 24 jam: {$expired['expired_rentals']} booking dibatalkan, {$expired['failed_payments']} pembayaran ditandai gagal.");

        $this->info('Memeriksa tagihan sewa aktif yang melewati jatuh tempo...');

        $overdueBills = Bill::with(['rental.user', 'rental.property'])
            ->where('status', BillStatus::PENDING)
            ->whereDate('due_date', '<', Carbon::today())
            ->whereHas('rental', fn ($q) => $q->where('status', '!=', RentalStatus::PAYMENT))
            ->get();

        if ($overdueBills->isEmpty()) {
            $this->info('Tidak ada tagihan yang melewati jatuh tempo hari ini.');
            return;
        }

        foreach ($overdueBills as $bill) {
            $bill->update(['status' => BillStatus::OVERDUE]);

            $rental = $bill->rental;
            if ($rental->status === \App\Enums\RentalStatus::PAYMENT) {
                $rental->update(['status' => \App\Enums\RentalStatus::CANCELLED]);
                
                if ($rental->property->occupied_unit > 0) {
                    $rental->property->decrement('occupied_unit');
                    $rental->property->refresh();
                    if ($rental->property->occupied_unit < $rental->property->unit && $rental->property->status === \App\Enums\PropertyStatus::FULL) {
                        $rental->property->update(['status' => \App\Enums\PropertyStatus::AVAILABLE]);
                    }
                }

                $nextInLine = \App\Models\WaitingList::with('user')
                    ->where('property_id', $rental->property_id)
                    ->where('status', \App\Enums\WaitingListStatus::WAITING)
                    ->oldest()
                    ->first();

                if ($nextInLine) {
                    $nextInLine->update([
                        'status' => \App\Enums\WaitingListStatus::OFFERED,
                        'offered_at' => Carbon::now(),
                        'confirmation_deadline_at' => Carbon::now()->addHours(24),
                    ]);

                    $nextInLine->user->notify(new GeneralNotification(
                        "Kabar Baik! Kamar Tersedia",
                        "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$rental->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . ".",
                        'notify_waiting_list'
                    ));
                }
            }

            ActivityLog::log(
                ActivityType::BILL,
                "Tagihan penyewaan telah melewati tanggal jatuh tempo.",
                "Tagihan {$bill->id} milik {$rental->user->name} sebesar Rp" . number_format($bill->amount, 0, ',', '.') . " melewati batas waktu."
            );

            $overdueMsg = "Halo {$rental->user->name}, tagihan penyewaan Anda untuk kamar {$rental->property->name} sebesar Rp" . number_format($bill->amount, 0, ',', '.') . " telah melewati batas waktu jatuh tempo. Silakan segera lakukan pembayaran atau hubungi admin.";

            \App\Models\SystemNotification::create([
                'user_id' => $rental->user_id,
                'rental_id' => $rental->id,
                'title' => 'Tagihan Melewati Jatuh Tempo',
                'message' => $overdueMsg,
                'type' => \App\Enums\NotificationType::PAYMENT_REMINDER,
                'target_audience' => 'single',
            ]);

            $rental->user->notify(new GeneralNotification(
                "Tagihan Melewati Jatuh Tempo",
                $overdueMsg,
                'notify_bill'
            ));
        }

        $this->info(count($overdueBills) . ' tagihan berhasil ditandai sebagai OVERDUE.');
    }
}
