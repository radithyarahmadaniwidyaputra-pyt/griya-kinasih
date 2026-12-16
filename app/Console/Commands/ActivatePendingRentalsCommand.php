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

class ActivatePendingRentalsCommand extends Command
{
    protected $signature = 'rentals:activate-pending';
    protected $description = 'Mengaktifkan rental yang statusnya PENDING saat hari start_date tiba.';

    public function handle()
    {
        $this->info('Memeriksa rental yang siap aktif hari ini...');

        $rentals = Rental::with(['user', 'property'])
            ->where('status', RentalStatus::PENDING)
            ->whereDate('start_date', '<=', Carbon::today())
            ->get();

        if ($rentals->isEmpty()) {
            $this->info('Tidak ada rental yang siap diaktifkan.');
            return;
        }

        DB::transaction(function () use ($rentals) {
            foreach ($rentals as $rental) {
                $rental->update(['status' => RentalStatus::ACTIVE]);

                ActivityLog::log(
                    ActivityType::RENTAL,
                    "Masa sewa pengguna telah dimulai.",
                    "Penyewaan {$rental->property->name} oleh {$rental->user->name} telah aktif."
                );

                $activeMsg = "Halo {$rental->user->name}, masa penyewaan Anda untuk {$rental->property->name} telah dimulai hari ini. Semoga Anda nyaman berada di Griya Kinasih!";

                \App\Models\SystemNotification::create([
                    'user_id' => $rental->user_id,
                    'rental_id' => $rental->id,
                    'title' => 'Penyewaan Kamar Anda Telah Aktif',
                    'message' => $activeMsg,
                    'type' => \App\Enums\NotificationType::RENTAL_UPDATE,
                    'target_audience' => 'single',
                ]);

                $rental->user->notify(new GeneralNotification(
                    "Penyewaan Kamar Anda Telah Aktif",
                    $activeMsg,
                    'notify_rental_expiry'
                ));
            }
        });

        $this->info(count($rentals) . ' rental berhasil diaktifkan.');
    }
}
