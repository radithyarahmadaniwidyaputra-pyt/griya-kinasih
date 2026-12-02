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

                $rental->user->notify(new GeneralNotification(
                    "Penyewaan Kamar Anda Telah Aktif",
                    "Halo {$rental->user->name}, masa penyewaan Anda untuk {$rental->property->name} telah dimulai hari ini. Semoga Anda nyaman berada di Griya Kinasih!",
                    'notify_rental_expiry'
                ));
            }
        });

        $this->info(count($rentals) . ' rental berhasil diaktifkan.');
    }
}
