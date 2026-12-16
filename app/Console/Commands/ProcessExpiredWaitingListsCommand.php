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

        $processed = \App\Services\BookingExpiryService::processExpiredWaitingLists();

        if ($processed === 0) {
            $this->info('Tidak ada waiting list yang expired.');
            return;
        }

        $this->info($processed . ' waiting list berhasil ditandai sebagai EXPIRED.');
    }
}
