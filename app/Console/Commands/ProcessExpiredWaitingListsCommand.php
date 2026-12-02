<?php

namespace App\Console\Commands;

use App\Enums\ActivityType;
use App\Enums\WaitingListStatus;
use App\Models\ActivityLog;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Helpers\GeneralNotification;

class ProcessExpiredWaitingListsCommand extends Command
{
    protected $signature = 'waiting-lists:process-expired';
    protected $description = 'Mengubah status waiting list yang melewati batas waktu konfirmasi menjadi EXPIRED.';

    public function handle()
    {
        $this->info('Memeriksa waiting list yang melewati batas waktu konfirmasi...');

        $waitingLists = WaitingList::with(['user', 'property'])
            ->where('status', WaitingListStatus::OFFERED)
            ->where('confirmation_deadline_at', '<', Carbon::now())
            ->get();

        if ($waitingLists->isEmpty()) {
            $this->info('Tidak ada waiting list yang expired.');
            return;
        }

        DB::transaction(function () use ($waitingLists) {
            foreach ($waitingLists as $wl) {
                $wl->update(['status' => WaitingListStatus::EXPIRED]);

                ActivityLog::log(
                    ActivityType::WAITING_LIST,
                    "Penawaran waiting list telah kedaluwarsa.",
                    "Penawaran kamar {$wl->property->name} untuk {$wl->user->name} telah melewati batas waktu konfirmasi."
                );

                $wl->user->notify(new GeneralNotification(
                    "Tawaran Kamar Kedaluwarsa",
                    "Halo {$wl->user->name}, batas waktu konfirmasi untuk tawaran kamar {$wl->property->name} telah habis. Status waiting list Anda telah dibatalkan.",
                    'notify_waiting_list'
                ));

                // Lanjut tawarkan ke antrean berikutnya
                $nextInLine = \App\Models\WaitingList::with('user')
                    ->where('property_id', $wl->property_id)
                    ->where('status', WaitingListStatus::WAITING)
                    ->oldest()
                    ->first();

                if ($nextInLine) {
                    $nextInLine->update([
                        'status' => WaitingListStatus::OFFERED,
                        'offered_at' => Carbon::now(),
                        'confirmation_deadline_at' => Carbon::now()->addHours(24),
                    ]);

                    ActivityLog::log(
                        ActivityType::WAITING_LIST,
                        "Kamar tersedia, penawaran lanjut dikirim.",
                        "Kamar {$wl->property->name} dilimpahkan tawarannya ke {$nextInLine->user->name}."
                    );

                    $nextInLine->user->notify(new GeneralNotification(
                        "Kabar Baik! Kamar Tersedia",
                        "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$wl->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . ".",
                        'notify_waiting_list'
                    ));
                }
            }
        });

        $this->info(count($waitingLists) . ' waiting list berhasil ditandai sebagai EXPIRED.');
    }
}
