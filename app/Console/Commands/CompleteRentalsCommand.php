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

                // Cek antrean
                $nextInLine = \App\Models\WaitingList::with('user')
                    ->where('property_id', $rental->property_id)
                    ->where('status', \App\Enums\WaitingListStatus::WAITING)
                    ->oldest()
                    ->first();

                if ($nextInLine) {
                    $offerDeadline = Carbon::now()->addHours(24);
                    $nextInLine->update([
                        'status' => \App\Enums\WaitingListStatus::OFFERED,
                        'offered_at' => Carbon::now(),
                        'confirmation_deadline_at' => $offerDeadline,
                    ]);

                    ActivityLog::log(
                        ActivityType::WAITING_LIST,
                        "Kamar tersedia, penawaran dikirim.",
                        "Kamar {$rental->property->name} ditawarkan ke {$nextInLine->user->name}."
                    );

                    $offerMsg = "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$rental->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . $offerDeadline->translatedFormat('d F Y H:i') . ".";

                    \App\Models\SystemNotification::create([
                        'user_id' => $nextInLine->user->id,
                        'title' => 'Kabar Baik! Kamar Tersedia',
                        'message' => $offerMsg,
                        'type' => \App\Enums\NotificationType::WAITING_LIST_UPDATE,
                        'target_audience' => 'single',
                    ]);

                    $nextInLine->user->notify(new GeneralNotification(
                        "Kabar Baik! Kamar Tersedia",
                        $offerMsg,
                        'notify_waiting_list'
                    ));
                }
            }
        });

        $this->info(count($rentals) . ' rental berhasil diselesaikan.');
    }
}
