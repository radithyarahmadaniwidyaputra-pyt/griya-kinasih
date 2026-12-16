<?php

namespace App\Console\Commands;

use App\Enums\ActivityType;
use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Helpers\GeneralNotification;

class CompleteRentalsCommand extends Command
{
    protected $signature = 'rentals:complete';
    protected $description = 'Menyelesaikan rental yang masa sewanya telah habis.';

    public function handle()
    {
        $this->info('Memeriksa rental yang sudah habis masa sewanya...');

        $rentals = Rental::with(['user', 'property'])
            ->where('status', RentalStatus::ACTIVE)
            ->whereDate('end_date', '<', Carbon::today())
            ->get();

        if ($rentals->isEmpty()) {
            $this->info('Tidak ada rental yang berakhir hari ini.');
            return;
        }

        DB::transaction(function () use ($rentals) {
            foreach ($rentals as $rental) {
                $rental->update(['status' => RentalStatus::COMPLETED]);
                
                if ($rental->property->occupied_unit > 0) {
                    $rental->property->decrement('occupied_unit');
                    $rental->property->refresh();
                    if ($rental->property->occupied_unit < $rental->property->unit && $rental->property->status === \App\Enums\PropertyStatus::FULL) {
                        $rental->property->update(['status' => \App\Enums\PropertyStatus::AVAILABLE]);
                    }
                }

                ActivityLog::log(
                    ActivityType::RENTAL,
                    "Masa sewa pengguna telah selesai.",
                    "Penyewaan {$rental->property->name} oleh {$rental->user->name} telah selesai. Kapasitas properti diperbarui."
                );

                $completedMsg = "Halo {$rental->user->name}, masa penyewaan Anda untuk kamar {$rental->property->name} telah selesai. Terima kasih telah menggunakan layanan kami. Silakan tinggalkan review di aplikasi!";

                \App\Models\SystemNotification::create([
                    'user_id' => $rental->user_id,
                    'rental_id' => $rental->id,
                    'title' => 'Masa Penyewaan Telah Berakhir',
                    'message' => $completedMsg,
                    'type' => \App\Enums\NotificationType::RENTAL_UPDATE,
                    'target_audience' => 'single',
                ]);

                $rental->user->notify(new GeneralNotification(
                    "Masa Penyewaan Telah Berakhir",
                    $completedMsg,
                    'notify_rental_expiry'
                ));

                // Tawarkan slot bebas ke antrean FIFO bila properti tidak sedang MAINTENANCE
                if ($rental->property && $rental->property->status !== \App\Enums\PropertyStatus::MAINTENANCE) {
                    \App\Services\BookingExpiryService::offerAvailableUnitsToWaitingList($rental->property->fresh());
                }
            }
        });

        $this->info(count($rentals) . ' rental berhasil diselesaikan.');
    }
}
