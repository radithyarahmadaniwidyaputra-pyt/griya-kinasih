<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\RentalStatus;
use App\Enums\WaitingListStatus;
use App\Helpers\GeneralNotification;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\SystemNotification;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingExpiryService
{
    public const BOOKING_PAYMENT_HOURS = 24;

    /**
     * Hitung batas waktu pembayaran 24 jam untuk booking awal.
     */
    public static function getBookingDeadline(Rental $rental, ?Bill $bill = null): Carbon
    {
        $anchor = $bill?->created_at ?? $rental->created_at ?? Carbon::now();

        return Carbon::parse($anchor)->copy()->addHours(self::BOOKING_PAYMENT_HOURS);
    }

    /**
     * Periksa apakah booking awal (status pembayaran) telah melewati batas 24 jam atau jatuh tempo lampau.
     */
    public static function isBookingExpired(Rental $rental, ?Bill $bill = null, ?Carbon $now = null): bool
    {
        if ($rental->status !== RentalStatus::PAYMENT) {
            return false;
        }

        $now = $now ?? Carbon::now();
        $deadline = self::getBookingDeadline($rental, $bill);

        if ($now->greaterThanOrEqualTo($deadline)) {
            return true;
        }

        if ($bill && $bill->due_date && Carbon::parse($bill->due_date)->startOfDay()->lt($now->copy()->startOfDay())) {
            return true;
        }

        return false;
    }

    /**
     * Proses seluruh booking yang melewati batas pembayaran 24 jam dan pembayaran pending yang kedaluwarsa.
     * - Ubah status payment pending > 24 jam menjadi FAILED ('gagal') dengan midtrans_status 'expire'.
     * - Batalkan rental (status 'batal') & tagihan awal (status 'batal').
     * - Kembalikan occupied_unit properti dan ubah status properti kembali ke 'tersedia' jika sebelumnya penuh.
     * - Tawarkan unit ke antrean Waiting List berikutnya bila ada.
     */
    public static function processExpiredBookings(bool $sendWhatsApp = true): array
    {
        $now = Carbon::now();
        $cutoff24h = $now->copy()->subHours(self::BOOKING_PAYMENT_HOURS);
        $today = $now->copy()->startOfDay()->format('Y-m-d');

        // Fast-path check agar request normal tanpa data kedaluwarsa nyaris 0 ms overhead.
        $hasExpiredRentals = Rental::where('status', RentalStatus::PAYMENT)
            ->where(function ($q) use ($cutoff24h, $today) {
                $q->where('created_at', '<=', $cutoff24h)
                    ->orWhereHas('bills', function ($qb) use ($cutoff24h, $today) {
                        $qb->whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE])
                            ->where(function ($qd) use ($cutoff24h, $today) {
                                $qd->where('created_at', '<=', $cutoff24h)
                                    ->orWhereDate('due_date', '<', $today);
                            });
                    });
            })
            ->exists();

        $hasExpiredPayments = Payment::where('status', PaymentStatus::PENDING)
            ->where(function ($q) use ($now, $cutoff24h) {
                $q->where('created_at', '<=', $cutoff24h)
                    ->orWhere(function ($qe) use ($now) {
                        $qe->whereNotNull('expires_at')->where('expires_at', '<=', $now);
                    })
                    ->orWhereHas('bill', function ($qb) {
                        $qb->whereIn('status', [BillStatus::PAID, BillStatus::CANCELLED])
                            ->orWhereHas('rental', function ($qr) {
                                $qr->whereIn('status', [
                                    RentalStatus::CANCELLED,
                                    RentalStatus::TERMINATED,
                                    RentalStatus::COMPLETED,
                                ]);
                            });
                    });
            })
            ->exists();

        if (!$hasExpiredRentals && !$hasExpiredPayments) {
            return ['expired_rentals' => 0, 'failed_payments' => 0];
        }

        $expiredRentalsCount = 0;
        $failedPaymentsCount = 0;
        $paymentsToExpireOnMidtrans = [];
        $notificationsToDispatch = [];

        if ($hasExpiredRentals) {
            $candidates = Rental::with(['user', 'property', 'bills.payments'])
                ->where('status', RentalStatus::PAYMENT)
                ->where(function ($q) use ($cutoff24h, $today) {
                    $q->where('created_at', '<=', $cutoff24h)
                        ->orWhereHas('bills', function ($qb) use ($cutoff24h, $today) {
                            $qb->whereIn('status', [BillStatus::PENDING, BillStatus::OVERDUE])
                                ->where(function ($qd) use ($cutoff24h, $today) {
                                    $qd->where('created_at', '<=', $cutoff24h)
                                        ->orWhereDate('due_date', '<', $today);
                                });
                        });
                })
                ->get();

            foreach ($candidates as $candidate) {
                $firstBill = $candidate->bills->sortBy('created_at')->first();
                if (!self::isBookingExpired($candidate, $firstBill, $now)) {
                    continue;
                }

                // Jika tagihan sudah benar-benar lunas, jangan dibatalkan.
                if ($firstBill && $firstBill->status === BillStatus::PAID) {
                    continue;
                }

                // Cek cepat ke Midtrans bila ada transaksi pending real, agar pembayaran yang sebenarnya sudah settlement tidak dibatalkan.
                if ($firstBill && self::hasSettledMidtransPayment($firstBill)) {
                    continue;
                }

                $deadline = self::getBookingDeadline($candidate, $firstBill);

                $outcome = DB::transaction(function () use ($candidate, $deadline, $now) {
                    $rental = Rental::lockForUpdate()
                        ->with(['user', 'bills.payments'])
                        ->find($candidate->id);

                    if (!$rental || $rental->status !== RentalStatus::PAYMENT) {
                        return null;
                    }

                    $hasPaidBill = $rental->bills->contains(fn (Bill $b) => $b->status === BillStatus::PAID);
                    if ($hasPaidBill) {
                        return null;
                    }

                    $property = Property::lockForUpdate()->find($rental->property_id);

                    $failedCount = 0;
                    $midtransIds = [];

                    foreach ($rental->bills as $bill) {
                        foreach ($bill->payments as $payment) {
                            if ($payment->status === PaymentStatus::PENDING) {
                                $payment->update([
                                    'status' => PaymentStatus::FAILED,
                                    'midtrans_status' => !in_array($payment->midtrans_status, [null, '', 'pending', 'local_simulation'], true)
                                        ? $payment->midtrans_status
                                        : 'expire',
                                    'expires_at' => $payment->expires_at ?? $deadline,
                                ]);
                                $failedCount++;

                                if ($payment->midtrans_status !== 'local_simulation' && !empty($payment->snap_token)) {
                                    $midtransIds[] = $payment->id;
                                }
                            }
                        }

                        if (in_array($bill->status, [BillStatus::PENDING, BillStatus::OVERDUE], true)) {
                            $bill->update(['status' => BillStatus::CANCELLED]);
                        }
                    }

                    $rental->update(['status' => RentalStatus::CANCELLED]);

                    $offeredEntry = null;
                    if ($property) {
                        if ((int) $property->occupied_unit > 0) {
                            $property->decrement('occupied_unit');
                            $property->refresh();
                        }

                        if ((int) $property->occupied_unit < (int) $property->unit && $property->status === PropertyStatus::FULL) {
                            $property->update(['status' => PropertyStatus::AVAILABLE]);
                            $property->refresh();
                        }

                        if ((int) $property->occupied_unit < (int) $property->unit && $property->status === PropertyStatus::AVAILABLE) {
                            $activeOffersNow = WaitingList::where('property_id', $property->id)
                                ->where('status', WaitingListStatus::OFFERED)
                                ->where(function ($q) use ($now) {
                                    $q->whereNull('confirmation_deadline_at')
                                      ->orWhere('confirmation_deadline_at', '>=', $now);
                                })
                                ->count();

                            if (((int) $property->occupied_unit + $activeOffersNow) < (int) $property->unit) {
                                $nextInLine = WaitingList::with('user')
                                    ->where('property_id', $property->id)
                                    ->where('status', WaitingListStatus::WAITING)
                                    ->oldest()
                                    ->lockForUpdate()
                                    ->first();

                                if ($nextInLine && $nextInLine->user) {
                                    $offerDeadline = $now->copy()->addHours(self::BOOKING_PAYMENT_HOURS);
                                    $nextInLine->update([
                                        'status' => WaitingListStatus::OFFERED,
                                        'offered_at' => $now,
                                        'confirmation_deadline_at' => $offerDeadline,
                                    ]);
                                    $offeredEntry = [
                                        'user' => $nextInLine->user,
                                        'property_name' => $property->name,
                                        'deadline_text' => $offerDeadline->translatedFormat('d F Y H:i'),
                                    ];
                                }
                            }
                        }
                    }

                    $user = $rental->user;
                    $propName = $property?->name ?? 'Properti Griya Kinasih';
                    $billAmount = (float) ($rental->bills->first()?->amount ?? ($property?->price ?? 0));
                    $amountText = 'Rp' . number_format($billAmount, 0, ',', '.');

                    ActivityLog::log(
                        ActivityType::PAYMENT,
                        'Pembayaran booking melewati batas 24 jam (Gagal / Dibatalkan otomatis).',
                        "Booking {$rental->id} untuk {$propName} oleh " . ($user?->name ?? 'Pengguna') . " sebesar {$amountText} otomatis dibatalkan dan unit kembali tersedia."
                    );

                    $userNotification = null;
                    if ($user) {
                        $msg = "Halo {$user->name}, batas waktu pembayaran 24 jam untuk booking {$propName} ({$amountText}) telah berakhir. Status pembayaran diperbarui menjadi Gagal, booking dibatalkan otomatis, dan unit dikembalikan ke ketersediaan.";
                        SystemNotification::create([
                            'user_id' => $user->id,
                            'rental_id' => $rental->id,
                            'title' => 'Pembayaran Gagal (Batas 24 Jam Berakhir)',
                            'message' => $msg,
                            'type' => NotificationType::PAYMENT_REMINDER,
                            'target_audience' => 'single',
                        ]);

                        $userNotification = [
                            'user' => $user,
                            'title' => 'Pembayaran Gagal (Batas 24 Jam Berakhir)',
                            'message' => $msg,
                            'setting' => 'notify_payment',
                        ];
                    }

                    if ($offeredEntry) {
                        $wlMsg = "Halo {$offeredEntry['user']->name}, giliran Anda telah tiba! Unit {$offeredEntry['property_name']} sekarang tersedia kembali. Silakan lakukan konfirmasi di aplikasi sebelum {$offeredEntry['deadline_text']}.";
                        SystemNotification::create([
                            'user_id' => $offeredEntry['user']->id,
                            'title' => 'Kabar Baik! Unit Tersedia',
                            'message' => $wlMsg,
                            'type' => NotificationType::WAITING_LIST_UPDATE,
                            'target_audience' => 'single',
                        ]);
                        $offeredEntry['message'] = $wlMsg;
                    }

                    return [
                        'failed_count' => $failedCount,
                        'midtrans_ids' => $midtransIds,
                        'user_notification' => $userNotification,
                        'offered_entry' => $offeredEntry,
                    ];
                });

                if ($outcome) {
                    $expiredRentalsCount++;
                    $failedPaymentsCount += $outcome['failed_count'];
                    $paymentsToExpireOnMidtrans = array_merge($paymentsToExpireOnMidtrans, $outcome['midtrans_ids']);

                    if ($sendWhatsApp) {
                        if (!empty($outcome['user_notification'])) {
                            $notificationsToDispatch[] = $outcome['user_notification'];
                        }
                        if (!empty($outcome['offered_entry'])) {
                            $notificationsToDispatch[] = [
                                'user' => $outcome['offered_entry']['user'],
                                'title' => 'Kabar Baik! Unit Tersedia',
                                'message' => $outcome['offered_entry']['message'],
                                'setting' => 'notify_waiting_list',
                            ];
                        }
                    }
                }
            }
        }

        // Tangani sisa pembayaran PENDING standalone yang sudah melewati 24 jam atau milik tagihan/sewaan yang sudah ditutup.
        $stalePayments = Payment::with(['bill.rental'])
            ->where('status', PaymentStatus::PENDING)
            ->where(function ($q) use ($now, $cutoff24h) {
                $q->where('created_at', '<=', $cutoff24h)
                    ->orWhere(function ($qe) use ($now) {
                        $qe->whereNotNull('expires_at')->where('expires_at', '<=', $now);
                    })
                    ->orWhereHas('bill', function ($qb) {
                        $qb->whereIn('status', [BillStatus::PAID, BillStatus::CANCELLED])
                            ->orWhereHas('rental', function ($qr) {
                                $qr->whereIn('status', [
                                    RentalStatus::CANCELLED,
                                    RentalStatus::TERMINATED,
                                    RentalStatus::COMPLETED,
                                ]);
                            });
                    });
            })
            ->get();

        foreach ($stalePayments as $payment) {
            $bill = $payment->bill;
            $rental = $bill?->rental;

            if ($bill && $bill->status === BillStatus::PAID) {
                $payment->update([
                    'status' => PaymentStatus::CANCELLED,
                    'midtrans_status' => 'superseded',
                ]);
                continue;
            }

            // Jika pembayaran real Midtrans sudah settlement sebelum dianggap gagal, lewati.
            if ($bill && self::isSinglePaymentSettledOnMidtrans($payment)) {
                continue;
            }

            $isPast24h = ($payment->expires_at && $payment->expires_at->lte($now))
                || ($payment->created_at && $payment->created_at->lte($cutoff24h));

            $payment->update([
                'status' => PaymentStatus::FAILED,
                'midtrans_status' => !in_array($payment->midtrans_status, [null, '', 'pending', 'local_simulation'], true)
                    ? $payment->midtrans_status
                    : ($isPast24h ? 'expire' : 'cancel'),
                'expires_at' => $payment->expires_at ?? $payment->created_at?->copy()->addHours(self::BOOKING_PAYMENT_HOURS),
            ]);
            $failedPaymentsCount++;

            if ($payment->midtrans_status !== 'local_simulation' && !empty($payment->snap_token)) {
                $paymentsToExpireOnMidtrans[] = $payment->id;
            }
        }

        // Tutup order di Midtrans (best-effort, tidak memblokir bila Midtrans sudah 404/expire).
        self::expireMidtransOrdersQuietly(array_unique($paymentsToExpireOnMidtrans));

        // Kirim notifikasi WhatsApp di luar transaksi database agar tidak memperlambat lock.
        foreach ($notificationsToDispatch as $item) {
            try {
                $item['user']->notify(new GeneralNotification($item['title'], $item['message'], $item['setting']));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi auto-expiry: ' . $e->getMessage());
            }
        }

        return [
            'expired_rentals' => $expiredRentalsCount,
            'failed_payments' => $failedPaymentsCount,
        ];
    }

    /**
     * Proses penawaran Waiting List (OFFERED) yang sudah melewati confirmation_deadline_at
     * dan limpahkan giliran secara FIFO ke pengantre WAITING berikutnya.
     */
    public static function processExpiredWaitingLists(?string $propertyId = null, bool $sendWhatsApp = true): int
    {
        $now = Carbon::now();

        $query = WaitingList::where('status', WaitingListStatus::OFFERED)
            ->whereNotNull('confirmation_deadline_at')
            ->where('confirmation_deadline_at', '<', $now);

        if ($propertyId !== null) {
            $query->where('property_id', $propertyId);
        }

        if (!$query->exists()) {
            return 0;
        }

        $expiredItems = WaitingList::with(['user', 'property'])
            ->where('status', WaitingListStatus::OFFERED)
            ->whereNotNull('confirmation_deadline_at')
            ->where('confirmation_deadline_at', '<', $now)
            ->when($propertyId !== null, fn ($q) => $q->where('property_id', $propertyId))
            ->orderBy('offered_at')
            ->get();

        $processed = 0;
        $notificationsToDispatch = [];

        DB::transaction(function () use ($expiredItems, &$processed, &$notificationsToDispatch) {
            foreach ($expiredItems as $candidate) {
                $wl = WaitingList::with(['user', 'property'])->lockForUpdate()->find($candidate->id);
                if (!$wl || $wl->status !== WaitingListStatus::OFFERED || !$wl->confirmation_deadline_at || $wl->confirmation_deadline_at->gte(Carbon::now())) {
                    continue;
                }

                $wl->update(['status' => WaitingListStatus::EXPIRED]);
                $processed++;

                $propName = $wl->property?->name ?? 'Properti Griya Kinasih';
                $userName = $wl->user?->name ?? 'Pengguna';

                ActivityLog::log(
                    ActivityType::WAITING_LIST,
                    'Penawaran waiting list telah kedaluwarsa.',
                    "Penawaran kamar {$propName} untuk {$userName} telah melewati batas waktu konfirmasi."
                );

                if ($wl->user) {
                    $expMsg = "Halo {$wl->user->name}, batas waktu konfirmasi untuk tawaran kamar {$propName} telah habis. Status waiting list Anda telah kedaluwarsa.";
                    SystemNotification::create([
                        'user_id' => $wl->user->id,
                        'title' => 'Tawaran Kamar Kedaluwarsa',
                        'message' => $expMsg,
                        'type' => NotificationType::WAITING_LIST_UPDATE,
                        'target_audience' => 'single',
                    ]);
                    $notificationsToDispatch[] = [
                        'user' => $wl->user,
                        'title' => 'Tawaran Kamar Kedaluwarsa',
                        'message' => $expMsg,
                        'setting' => 'notify_waiting_list',
                    ];
                }

                $property = Property::lockForUpdate()->find($wl->property_id);
                if (!$property || $property->status === PropertyStatus::MAINTENANCE) {
                    continue;
                }

                $nowInner = Carbon::now();
                $activeOffers = WaitingList::where('property_id', $property->id)
                    ->where('status', WaitingListStatus::OFFERED)
                    ->where(function ($q) use ($nowInner) {
                        $q->whereNull('confirmation_deadline_at')
                          ->orWhere('confirmation_deadline_at', '>=', $nowInner);
                    })
                    ->count();

                if (((int) $property->occupied_unit + $activeOffers) < (int) $property->unit) {
                    $nextInLine = WaitingList::with('user')
                        ->where('property_id', $wl->property_id)
                        ->where('status', WaitingListStatus::WAITING)
                        ->oldest()
                        ->lockForUpdate()
                        ->first();

                    if ($nextInLine && $nextInLine->user) {
                        $deadline = $nowInner->copy()->addHours(self::BOOKING_PAYMENT_HOURS);
                        $nextInLine->update([
                            'status' => WaitingListStatus::OFFERED,
                            'offered_at' => $nowInner,
                            'confirmation_deadline_at' => $deadline,
                        ]);

                        ActivityLog::log(
                            ActivityType::WAITING_LIST,
                            'Kamar tersedia, penawaran lanjut dikirim.',
                            "Kamar {$propName} dilimpahkan tawarannya ke {$nextInLine->user->name}."
                        );

                        $offerMsg = "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$propName} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . $deadline->translatedFormat('d F Y H:i') . '.';
                        SystemNotification::create([
                            'user_id' => $nextInLine->user->id,
                            'title' => 'Kabar Baik! Kamar Tersedia',
                            'message' => $offerMsg,
                            'type' => NotificationType::WAITING_LIST_UPDATE,
                            'target_audience' => 'single',
                        ]);
                        $notificationsToDispatch[] = [
                            'user' => $nextInLine->user,
                            'title' => 'Kabar Baik! Kamar Tersedia',
                            'message' => $offerMsg,
                            'setting' => 'notify_waiting_list',
                        ];
                    }
                }
            }
        });

        if ($sendWhatsApp) {
            foreach ($notificationsToDispatch as $item) {
                try {
                    $item['user']->notify(new GeneralNotification($item['title'], $item['message'], $item['setting']));
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim notifikasi waiting list expired/handoff: ' . $e->getMessage());
                }
            }
        }

        return $processed;
    }

    /**
     * Tawarkan slot unit properti yang benar-benar kosong & belum ter-reservasi kepada pengantre WAITING secara FIFO.
     * Aman dipanggil untuk properti multi-unit dan otomatis menolak penawaran bila properti berstatus MAINTENANCE.
     */
    public static function offerAvailableUnitsToWaitingList(Property $property, bool $sendWhatsApp = true): int
    {
        self::processExpiredWaitingLists($property->id, $sendWhatsApp);

        $dispatches = DB::transaction(function () use ($property) {
            $lockedProp = Property::lockForUpdate()->find($property->id);
            if (!$lockedProp || $lockedProp->status === PropertyStatus::MAINTENANCE) {
                return [];
            }

            $actualOccupied = Rental::where('property_id', $lockedProp->id)
                ->whereIn('status', [RentalStatus::PAYMENT, RentalStatus::PENDING, RentalStatus::ACTIVE])
                ->count();
            $effectiveOccupied = max((int) $lockedProp->occupied_unit, $actualOccupied);

            $now = Carbon::now();
            $activeOffersCount = WaitingList::where('property_id', $lockedProp->id)
                ->where('status', WaitingListStatus::OFFERED)
                ->where(function ($q) use ($now) {
                    $q->whereNull('confirmation_deadline_at')
                      ->orWhere('confirmation_deadline_at', '>=', $now);
                })
                ->count();

            $freeUnreserved = max(0, (int) $lockedProp->unit - $effectiveOccupied - $activeOffersCount);
            if ($freeUnreserved <= 0) {
                return [];
            }

            if ($effectiveOccupied < (int) $lockedProp->unit && $lockedProp->status === PropertyStatus::FULL) {
                $lockedProp->update(['status' => PropertyStatus::AVAILABLE]);
                $lockedProp->refresh();
            }

            $waiters = WaitingList::with('user')
                ->where('property_id', $lockedProp->id)
                ->where('status', WaitingListStatus::WAITING)
                ->oldest()
                ->limit($freeUnreserved)
                ->lockForUpdate()
                ->get();

            $queued = [];
            foreach ($waiters as $waiter) {
                if (!$waiter->user) {
                    continue;
                }

                $offerDeadline = $now->copy()->addHours(self::BOOKING_PAYMENT_HOURS);
                $waiter->update([
                    'status' => WaitingListStatus::OFFERED,
                    'offered_at' => $now,
                    'confirmation_deadline_at' => $offerDeadline,
                ]);

                ActivityLog::log(
                    ActivityType::WAITING_LIST,
                    'Kamar tersedia, penawaran dikirim.',
                    "Kamar {$lockedProp->name} ditawarkan ke {$waiter->user->name}."
                );

                $offerMsg = "Halo {$waiter->user->name}, giliran Anda telah tiba! Kamar {$lockedProp->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . $offerDeadline->translatedFormat('d F Y H:i') . '.';

                SystemNotification::create([
                    'user_id' => $waiter->user->id,
                    'title' => 'Kabar Baik! Kamar Tersedia',
                    'message' => $offerMsg,
                    'type' => NotificationType::WAITING_LIST_UPDATE,
                    'target_audience' => 'single',
                ]);

                $queued[] = [
                    'user' => $waiter->user,
                    'title' => 'Kabar Baik! Kamar Tersedia',
                    'message' => $offerMsg,
                    'setting' => 'notify_waiting_list',
                ];
            }

            return $queued;
        });

        if ($sendWhatsApp) {
            foreach ($dispatches as $item) {
                try {
                    $item['user']->notify(new GeneralNotification($item['title'], $item['message'], $item['setting']));
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim notifikasi penawaran waiting list: ' . $e->getMessage());
                }
            }
        }

        return count($dispatches);
    }

    private static function hasSettledMidtransPayment(Bill $bill): bool
    {
        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey)) {
            return false;
        }

        foreach ($bill->payments as $payment) {
            if ($payment->status === PaymentStatus::SUCCESS) {
                return true;
            }
            if ($payment->status === PaymentStatus::PENDING && self::isSinglePaymentSettledOnMidtrans($payment)) {
                return true;
            }
        }

        return false;
    }

    private static function isSinglePaymentSettledOnMidtrans(Payment $payment): bool
    {
        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey) || $payment->midtrans_status === 'local_simulation' || empty($payment->snap_token)) {
            return false;
        }

        try {
            \Midtrans\Config::$serverKey = $serverKey;
            \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);
            $tx = (object) \Midtrans\Transaction::status($payment->id);
            $txStatus = $tx->transaction_status ?? '';
            $fraud = $tx->fraud_status ?? null;

            return $txStatus === 'settlement'
                || ($txStatus === 'capture' && $fraud !== 'challenge');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function expireMidtransOrdersQuietly(array $paymentIds): void
    {
        if (empty($paymentIds)) {
            return;
        }

        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey)) {
            return;
        }

        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);

        foreach ($paymentIds as $orderId) {
            try {
                \Midtrans\Transaction::expire($orderId);
            } catch (\Throwable $e) {
                // Abaikan bila transaksi di Midtrans memang belum dipilih metode (404) atau sudah expire.
            }
        }
    }
}
