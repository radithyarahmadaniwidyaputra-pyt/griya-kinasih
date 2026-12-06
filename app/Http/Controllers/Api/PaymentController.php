<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityType;
use App\Enums\BillStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\WaitingListStatus;
use App\Helpers\ApiResponse;
use App\Helpers\GeneralNotification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\Api\PaymentResource;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Models\WaitingList;
use App\Services\BookingExpiryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private function applyPaymentFilters($query, Request $request, bool $includeSearch = true): void
    {
        if ($includeSearch && ($search = $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhere('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('bill', function ($qBill) use ($search) {
                      $qBill->where('id', 'like', "%{$search}%")
                            ->orWhereHas('rental', function ($qRental) use ($search) {
                                $qRental->whereHas('user', function ($qUser) use ($search) {
                                    $qUser->where('name', 'like', "%{$search}%")
                                          ->orWhere('email', 'like', "%{$search}%")
                                          ->orWhere('phone_number', 'like', "%{$search}%");
                                })->orWhereHas('property', function ($qProperty) use ($search) {
                                    $qProperty->where('name', 'like', "%{$search}%");
                                });
                            });
                  });
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($method = ($request->query('method') ?? $request->query('payment_type'))) {
            $normalizedMethod = strtolower(trim((string) $method));
            $aliases = [
                'ewallet' => ['gopay', 'shopeepay', 'dana', 'ovo', 'linkaja', 'ewallet'],
                'bank_transfer' => ['bank_transfer', 'echannel', 'bca_va', 'bni_va', 'bri_va', 'permata_va', 'cimb_va', 'va'],
                'qris' => ['qris'],
            ];

            if (isset($aliases[$normalizedMethod])) {
                $terms = $aliases[$normalizedMethod];
                $query->where(function ($q) use ($terms) {
                    foreach ($terms as $term) {
                        $q->orWhere('payment_type', 'like', "%{$term}%");
                    }
                });
            } else {
                $query->where('payment_type', 'like', "%{$method}%");
            }
        }

        if ($fromDate = $request->query('from_date')) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate = $request->query('to_date')) {
            $query->whereDate('created_at', '<=', $toDate);
        }
    }

    public function index(Request $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $query = Payment::with(['bill.rental.user', 'bill.rental.property']);

        if ($request->user()->role !== Role::ADMIN) {
            $query->whereHas('bill.rental', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });
        }

        $this->applyPaymentFilters($query, $request);

        $payments = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data pembayaran berhasil diambil.',
            PaymentResource::collection($payments)->response()->getData(true)
        );
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();

        $gatewayEnabled = filter_var(Setting::get('payment_gateway_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);
        if (!$gatewayEnabled) {
            return ApiResponse::error('Pembayaran gateway sedang dinonaktifkan oleh pengelola.', null, 400);
        }

        $bill = Bill::with(['rental.user', 'rental.property', 'payments'])->findOrFail($request->bill_id);

        if ($request->user()->role !== Role::ADMIN && $bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if ($bill->status === BillStatus::PAID) {
            return ApiResponse::error('Tagihan ini sudah lunas dan order pembayaran telah ditutup.', null, 409);
        }

        if ($bill->status === BillStatus::CANCELLED) {
            return ApiResponse::error('Tagihan ini sudah dibatalkan dan tidak dapat dibayar.', null, 400);
        }

        if (in_array($bill->rental->status, [RentalStatus::CANCELLED, RentalStatus::TERMINATED, RentalStatus::COMPLETED], true)) {
            return ApiResponse::error('Sewaan ini sudah tidak aktif sehingga pembayaran tidak dapat diproses.', null, 400);
        }

        if (BookingExpiryService::isBookingExpired($bill->rental, $bill)) {
            BookingExpiryService::processExpiredBookings();
            return ApiResponse::error('Batas waktu pembayaran 24 jam telah berakhir. Booking dibatalkan otomatis dan unit kembali tersedia.', null, 400);
        }

        $paymentExpiresAt = $bill->rental->status === RentalStatus::PAYMENT
            ? BookingExpiryService::getBookingDeadline($bill->rental, $bill)
            : Carbon::now()->addHours(BookingExpiryService::BOOKING_PAYMENT_HOURS);
        $remainingSeconds = Carbon::now()->diffInSeconds($paymentExpiresAt, false);
        if ($remainingSeconds <= 0) {
            BookingExpiryService::processExpiredBookings();
            return ApiResponse::error('Batas waktu pembayaran 24 jam telah berakhir. Booking dibatalkan otomatis dan unit kembali tersedia.', null, 400);
        }

        $preference = $request->input('payment_preference');
        $serverKey = config('services.midtrans.server_key');
        $isLocalSim = empty($serverKey) && app()->environment(['local', 'testing']);

        if (empty($serverKey) && !$isLocalSim) {
            return ApiResponse::error('Konfigurasi MIDTRANS_SERVER_KEY belum tersedia.', null, 500);
        }

        // Sinkronkan terlebih dahulu semua pembayaran pending di Midtrans agar tidak terjadi pembayaran ganda
        if (!empty($serverKey)) {
            $pendingList = $bill->payments
                ->where('status', PaymentStatus::PENDING)
                ->filter(fn (Payment $p) => $p->midtrans_status !== 'local_simulation' && !empty($p->snap_token))
                ->sortByDesc('created_at');

            foreach ($pendingList as $pendingPay) {
                $this->syncPaymentWithMidtrans($pendingPay);
            }

            $bill->refresh();
            $bill->load(['rental.user', 'rental.property', 'payments']);

            if ($bill->status === BillStatus::PAID) {
                return ApiResponse::error('Tagihan ini sudah lunas dan order pembayaran telah ditutup.', null, 409);
            }

            if ($bill->status === BillStatus::CANCELLED || in_array($bill->rental->status, [RentalStatus::CANCELLED, RentalStatus::TERMINATED, RentalStatus::COMPLETED], true)) {
                return ApiResponse::error('Order pembayaran untuk tagihan ini sudah ditutup atau dibatalkan.', null, 400);
            }
        }

        // Kunci atomic pada baris tagihan untuk mencegah pembuatan 2 order sekaligus (double-click / back button)
        $lockOutcome = DB::transaction(function () use ($bill, $preference, $isLocalSim, $paymentExpiresAt) {
            $lockedBill = Bill::lockForUpdate()->with(['rental', 'payments'])->findOrFail($bill->id);

            if ($lockedBill->status === BillStatus::PAID) {
                return ['error' => ApiResponse::error('Tagihan ini sudah lunas dan order pembayaran telah ditutup.', null, 409)];
            }

            if ($lockedBill->status === BillStatus::CANCELLED || in_array($lockedBill->rental->status, [RentalStatus::CANCELLED, RentalStatus::TERMINATED, RentalStatus::COMPLETED], true)) {
                return ['error' => ApiResponse::error('Tagihan ini sudah dibatalkan atau sewaan tidak aktif.', null, 400)];
            }

            if (BookingExpiryService::isBookingExpired($lockedBill->rental, $lockedBill)) {
                return ['error' => ApiResponse::error('Batas waktu pembayaran 24 jam telah berakhir. Booking dibatalkan otomatis dan unit kembali tersedia.', null, 400)];
            }

            $freshCutoff = Carbon::now()->subHours(23);
            $reusable = $lockedBill->payments
                ->where('status', PaymentStatus::PENDING)
                ->sortByDesc('created_at')
                ->first(function (Payment $p) use ($isLocalSim, $freshCutoff) {
                    if ($p->expires_at && $p->expires_at->isPast()) {
                        return false;
                    }
                    if ($p->created_at && $p->created_at->lt($freshCutoff)) {
                        return false;
                    }
                    return $isLocalSim
                        ? $p->midtrans_status === 'local_simulation'
                        : ($p->midtrans_status !== 'local_simulation' && !empty($p->snap_token));
                });

            if ($reusable) {
                return ['reused' => $reusable];
            }

            $payment = Payment::create([
                'bill_id' => $lockedBill->id,
                'amount' => $lockedBill->amount,
                'status' => PaymentStatus::PENDING,
                'payment_type' => $preference ?: null,
                'expires_at' => $paymentExpiresAt,
            ]);

            if ($isLocalSim) {
                $payment->update([
                    'midtrans_status' => 'local_simulation',
                    'payment_type' => $preference ?: 'midtrans',
                ]);
            }

            return ['created' => $payment];
        });

        if (isset($lockOutcome['error'])) {
            return $lockOutcome['error'];
        }

        if (isset($lockOutcome['reused'])) {
            return ApiResponse::success(
                'Melanjutkan transaksi pembayaran yang sedang aktif.',
                new PaymentResource($lockOutcome['reused']->fresh(['bill.rental.user', 'bill.rental.property'])),
                200
            );
        }

        /** @var Payment $payment */
        $payment = $lockOutcome['created'];

        // Mode Simulasi Sandbox Lokal (ketika MIDTRANS_SERVER_KEY belum diisi di .env pada APP_ENV=local/testing)
        if ($isLocalSim) {
            return ApiResponse::success(
                'Transaksi simulasi Midtrans Sandbox lokal siap diproses.',
                new PaymentResource($payment->fresh(['bill.rental.user', 'bill.rental.property'])),
                201
            );
        }

        // Konfigurasi Midtrans Snap
        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $params = [
            'transaction_details' => [
                'order_id' => $payment->id,
                'gross_amount' => (int) $bill->amount,
            ],
            'item_details' => [[
                'id' => $bill->id,
                'price' => (int) $bill->amount,
                'quantity' => 1,
                'name' => Str::limit('Sewa ' . ($bill->rental->property->name ?? 'Griya Kinasih'), 50, ''),
            ]],
            'customer_details' => [
                'first_name' => $bill->rental->user->name,
                'email' => $bill->rental->user->email,
                'phone' => $bill->rental->user->phone_number ?? '081234567890',
            ],
            'callbacks' => [
                'finish' => url('/detail-pembayaran/' . $payment->id),
            ],
            'expiry' => [
                'start_time' => Carbon::now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => max(1, (int) ceil($remainingSeconds / 60)),
            ],
        ];

        $enabledMap = [
            'qris' => ['qris', 'other_qris'],
            'bank_transfer' => ['bank_transfer', 'echannel', 'bca_va', 'bni_va', 'bri_va', 'permata_va', 'other_va'],
            'ewallet' => ['gopay', 'shopeepay', 'dana'],
        ];
        if ($preference && isset($enabledMap[$preference])) {
            $params['enabled_payments'] = $enabledMap[$preference];
        }

        try {
            try {
                $snap = \Midtrans\Snap::createTransaction($params);
            } catch (\Exception $firstEx) {
                if (isset($params['enabled_payments'])) {
                    Log::warning('Midtrans enabled_payments fallback triggered: ' . $firstEx->getMessage());
                    unset($params['enabled_payments']);
                    $snap = \Midtrans\Snap::createTransaction($params);
                } else {
                    throw $firstEx;
                }
            }

            $payment->update([
                'snap_token' => $snap->token,
                'redirect_url' => $snap->redirect_url,
            ]);

            return ApiResponse::success(
                'Transaksi pembayaran berhasil dibuat.',
                new PaymentResource($payment->fresh(['bill.rental.user', 'bill.rental.property'])),
                201
            );
        } catch (\Exception $e) {
            Log::error('Midtrans Error: ' . $e->getMessage());

            $payment->update(['status' => PaymentStatus::FAILED]);
            return ApiResponse::error('Gagal membuat transaksi ke Midtrans.', null, 500);
        }
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        $payment->refresh()->load(['bill.rental.user', 'bill.rental.property']);

        if ($request->user()->role !== Role::ADMIN && $payment->bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        return ApiResponse::success(
            'Detail pembayaran berhasil diambil.',
            new PaymentResource($payment)
        );
    }

    private function syncPaymentWithMidtrans(Payment $payment): Payment
    {
        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey) || $payment->midtrans_status === 'local_simulation') {
            return $payment;
        }

        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);

        try {
            $tx = (object) \Midtrans\Transaction::status($payment->id);
            $status = $this->mapMidtransStatus(
                $tx->transaction_status ?? 'pending',
                $tx->payment_type ?? $payment->payment_type,
                $tx->fraud_status ?? null
            );

            $this->applyPaymentStatus($payment, $status, [
                'midtrans_status' => $tx->transaction_status ?? null,
                'payment_type' => $tx->payment_type ?? $payment->payment_type,
                'transaction_time' => $tx->transaction_time ?? Carbon::now(),
                'transaction_id' => $tx->transaction_id ?? $payment->transaction_id,
            ]);
        } catch (\Exception $e) {
            Log::warning('Midtrans sync notice for ' . $payment->id . ': ' . $e->getMessage());
        }

        return $payment->fresh(['bill.rental.user', 'bill.rental.property']);
    }

    public function sync(Request $request, Payment $payment): JsonResponse
    {
        BookingExpiryService::processExpiredBookings();
        $payment->refresh()->load(['bill.rental.user', 'bill.rental.property']);

        if ($request->user()->role !== Role::ADMIN && $payment->bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if ($payment->status === PaymentStatus::PENDING) {
            $payment = $this->syncPaymentWithMidtrans($payment);
        }

        return ApiResponse::success(
            'Status pembayaran berhasil disinkronkan.',
            new PaymentResource($payment)
        );
    }

    public function simulate(Request $request, Payment $payment): JsonResponse
    {
        if (!app()->environment(['local', 'testing']) || !empty(config('services.midtrans.server_key'))) {
            return ApiResponse::error('Simulasi pembayaran hanya tersedia di mode lokal tanpa Server Key Midtrans.', null, 403);
        }

        $payment->load(['bill.rental.user', 'bill.rental.property']);

        if ($request->user()->role !== Role::ADMIN && $payment->bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        if ($payment->status === PaymentStatus::SUCCESS || $payment->bill?->status === BillStatus::PAID) {
            return ApiResponse::error('Tagihan ini sudah lunas dan order pembayaran telah ditutup.', null, 409);
        }

        $validated = $request->validate([
            'outcome' => ['required', 'in:success,failed,expired'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $map = [
            'success' => [PaymentStatus::SUCCESS, 'settlement'],
            'failed' => [PaymentStatus::FAILED, 'deny'],
            'expired' => [PaymentStatus::EXPIRED, 'expire'],
        ];
        [$status, $midtransStatus] = $map[$validated['outcome']];

        $this->applyPaymentStatus($payment, $status, [
            'midtrans_status' => $midtransStatus,
            'payment_type' => $validated['payment_type'] ?? ($payment->payment_type ?: 'midtrans'),
            'transaction_time' => Carbon::now(),
            'transaction_id' => $payment->transaction_id ?: ('SIM-' . strtoupper(Str::random(10))),
        ]);

        return ApiResponse::success(
            'Simulasi pembayaran berhasil diproses.',
            new PaymentResource($payment->fresh(['bill.rental.user', 'bill.rental.property']))
        );
    }

    public function webhook(Request $request): JsonResponse
    {
        \Midtrans\Config::$serverKey = config('services.midtrans.server_key');
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);

        try {
            $notification = new \Midtrans\Notification();
        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $transaction = $notification->transaction_status;
        $type = $notification->payment_type;
        $orderId = $notification->order_id;
        $fraud = $notification->fraud_status;

        $payment = Payment::with(['bill.rental.user', 'bill.rental.property'])->where('id', $orderId)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $status = $this->mapMidtransStatus($transaction, $type, $fraud);

        $this->applyPaymentStatus($payment, $status, [
            'midtrans_status' => $transaction,
            'payment_type' => $type,
            'transaction_time' => $notification->transaction_time ?? Carbon::now(),
            'transaction_id' => $notification->transaction_id ?? $payment->transaction_id,
        ]);

        return response()->json(['message' => 'Callback processed']);
    }

    private function mapMidtransStatus(string $transaction, ?string $type, ?string $fraud): PaymentStatus
    {
        if ($transaction === 'capture') {
            if ($type === 'credit_card' && $fraud === 'challenge') {
                return PaymentStatus::PENDING;
            }
            return PaymentStatus::SUCCESS;
        }
        if ($transaction === 'settlement') {
            return PaymentStatus::SUCCESS;
        }
        if ($transaction === 'expire') {
            return PaymentStatus::FAILED;
        }
        if ($transaction === 'cancel') {
            return PaymentStatus::CANCELLED;
        }
        if ($transaction === 'deny') {
            return PaymentStatus::FAILED;
        }

        return PaymentStatus::PENDING;
    }

    private function applyPaymentStatus(Payment $payment, PaymentStatus $status, array $meta = []): Payment
    {
        $payment->loadMissing(['bill.rental.user', 'bill.rental.property']);
        $previousStatus = $payment->status;

        $updates = [
            'status' => $status,
            'midtrans_status' => $meta['midtrans_status'] ?? $payment->midtrans_status,
            'payment_type' => $meta['payment_type'] ?? $payment->payment_type,
            'transaction_time' => $meta['transaction_time'] ?? $payment->transaction_time,
            'transaction_id' => $meta['transaction_id'] ?? $payment->transaction_id,
        ];

        if ($status === PaymentStatus::SUCCESS && !$payment->settlement_time) {
            $updates['settlement_time'] = Carbon::now();
        }

        $payment->update($updates);

        if ($previousStatus === $status) {
            return $payment;
        }

        $bill = $payment->bill;
        $rental = $bill?->rental;
        $user = $rental?->user;
        $property = $rental?->property;

        if ($status === PaymentStatus::SUCCESS && $bill && $rental) {
            $bill->update(['status' => BillStatus::PAID]);

            // Tutup seluruh percobaan pembayaran pending lain pada tagihan yang sama agar tidak bisa dibayar ulang
            Payment::where('bill_id', $bill->id)
                ->where('id', '!=', $payment->id)
                ->where('status', PaymentStatus::PENDING)
                ->update([
                    'status' => PaymentStatus::CANCELLED,
                    'midtrans_status' => 'superseded',
                ]);

            if ($rental->status === RentalStatus::PAYMENT) {
                if (Carbon::parse($rental->start_date)->isToday() || Carbon::parse($rental->start_date)->isPast()) {
                    $rental->update(['status' => RentalStatus::ACTIVE]);
                } else {
                    $rental->update(['status' => RentalStatus::PENDING]);
                }
            }

            // Pastikan ketersediaan properti langsung tersinkron dan terkunci penuh jika seluruh unit terisi
            if ($property) {
                $occupyingCount = Rental::where('property_id', $property->id)
                    ->whereIn('status', [RentalStatus::PAYMENT, RentalStatus::PENDING, RentalStatus::ACTIVE])
                    ->count();
                $syncedOccupied = min((int) $property->unit, max((int) $property->occupied_unit, $occupyingCount));
                $propUpdates = ['occupied_unit' => $syncedOccupied];
                if ($syncedOccupied >= (int) $property->unit && $property->status !== PropertyStatus::MAINTENANCE) {
                    $propUpdates['status'] = PropertyStatus::FULL;
                }
                $property->update($propUpdates);
                $property->refresh();
            }

            if ($user && $property) {
                $amountText = 'Rp' . number_format((float) $payment->amount, 0, ',', '.');
                ActivityLog::log(
                    ActivityType::PAYMENT,
                    "{$user->name} menyelesaikan pembayaran tagihan.",
                    "Nominal: {$amountText}, Tagihan ID: {$bill->id}"
                );

                $msg = "Halo {$user->name}, pembayaran Anda sebesar {$amountText} untuk tagihan kamar {$property->name} telah berhasil kami terima. Terima kasih!";
                SystemNotification::create([
                    'user_id' => $user->id,
                    'rental_id' => $rental->id,
                    'title' => 'Pembayaran Berhasil Diterima',
                    'message' => $msg,
                    'type' => NotificationType::PAYMENT_SUCCESS,
                    'target_audience' => 'single',
                ]);

                $user->notify(new GeneralNotification("Pembayaran Berhasil Diterima", $msg, 'notify_payment'));
            }
        } elseif (in_array($status, [PaymentStatus::FAILED, PaymentStatus::EXPIRED, PaymentStatus::CANCELLED], true) && $bill && $rental) {
            if ($user && $property) {
                $amountText = 'Rp' . number_format((float) $payment->amount, 0, ',', '.');
                $msg = "Halo {$user->name}, pembayaran Anda sebesar {$amountText} untuk tagihan kamar {$property->name} berstatus gagal atau telah kedaluwarsa. Silakan lakukan pembayaran ulang jika Anda masih ingin melanjutkan sewa.";

                SystemNotification::create([
                    'user_id' => $user->id,
                    'rental_id' => $rental->id,
                    'title' => 'Pembayaran Tagihan Gagal/Kedaluwarsa',
                    'message' => $msg,
                    'type' => NotificationType::PAYMENT_REMINDER,
                    'target_audience' => 'single',
                ]);

                $user->notify(new GeneralNotification("Pembayaran Tagihan Gagal/Kedaluwarsa", $msg, 'notify_payment'));
            }

            $shouldCancelRental = in_array($status, [PaymentStatus::EXPIRED, PaymentStatus::CANCELLED], true)
                || ($status === PaymentStatus::FAILED && BookingExpiryService::isBookingExpired($rental, $bill));
            if ($rental->status === RentalStatus::PAYMENT && $shouldCancelRental) {
                $rental->update(['status' => RentalStatus::CANCELLED]);
                $bill->update(['status' => BillStatus::CANCELLED]);

                if ($property) {
                    if ($property->occupied_unit > 0) {
                        $property->decrement('occupied_unit');
                    }
                    $property->refresh();
                    if ($property->occupied_unit < $property->unit && $property->status !== PropertyStatus::MAINTENANCE) {
                        $property->update(['status' => PropertyStatus::AVAILABLE]);
                    }

                    $nextInLine = WaitingList::with('user')
                        ->where('property_id', $rental->property_id)
                        ->where('status', WaitingListStatus::WAITING)
                        ->oldest()
                        ->first();

                    if ($nextInLine && $nextInLine->user) {
                        $nextInLine->update([
                            'status' => WaitingListStatus::OFFERED,
                            'offered_at' => Carbon::now(),
                            'confirmation_deadline_at' => Carbon::now()->addHours(24),
                        ]);

                        $offerMsg = "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . ".";
                        SystemNotification::create([
                            'user_id' => $nextInLine->user->id,
                            'title' => 'Kabar Baik! Kamar Tersedia',
                            'message' => $offerMsg,
                            'type' => NotificationType::WAITING_LIST_UPDATE,
                            'target_audience' => 'single',
                        ]);
                        $nextInLine->user->notify(new GeneralNotification("Kabar Baik! Kamar Tersedia", $offerMsg, 'notify_waiting_list'));
                    }
                }
            }
        }

        return $payment;
    }

    public function invoice(Request $request, Payment $payment)
    {
        $payment->load(['bill.rental.user', 'bill.rental.property']);

        if ($request->user()->role !== Role::ADMIN && $payment->bill?->rental?->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', null, 403);
        }

        return self::renderInvoice($request, $payment, $request->user());
    }

    /**
     * Render HTML preview or downloadable A4 PDF invoice for an authorized viewer.
     */
    public static function renderInvoice(Request $request, Payment $payment, $user)
    {
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;
        $data = [
            'payment' => $payment,
            'isPdf' => $request->query('format') === 'pdf' || $request->boolean('download'),
            'backUrl' => $isAdmin
                ? route('admin.pembayaran')
                : route('detail-pembayaran', ['id' => $payment->id]),
            'backLabel' => $isAdmin
                ? 'Kembali ke Kelola Pembayaran'
                : 'Kembali ke Detail Pembayaran',
        ];

        if ($data['isPdf']) {
            $fontDir = storage_path('fonts');
            if (!is_dir($fontDir)) {
                @mkdir($fontDir, 0755, true);
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.payment_invoice', $data)
                ->setOption([
                    'fontDir' => $fontDir,
                    'fontCache' => $fontDir,
                    'chroot' => realpath(base_path()),
                    'dpi' => 96,
                    'isHtml5ParserEnabled' => true,
                    'isFontSubsettingEnabled' => true,
                    'defaultFont' => 'Poppins',
                ])
                ->setPaper('a4', 'portrait');
            return $pdf->download("Invoice-{$payment->id}.pdf");
        }

        return view('invoices.payment_invoice', $data);
    }

    public function exportCsv(Request $request)
    {
        BookingExpiryService::processExpiredBookings();

        $query = Payment::with(['bill.rental.user', 'bill.rental.property']);

        $this->applyPaymentFilters($query, $request);

        $payments = $query->latest()->get();

        $filename = 'transaksi-pembayaran-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($payments) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID Transaksi',
                'ID Tagihan',
                'ID Sewaan',
                'Nama Penyewa',
                'Email',
                'No Telepon',
                'Properti',
                'Nominal (Rp)',
                'Metode Pembayaran',
                'Waktu Transaksi',
                'Status'
            ], ';');

            foreach ($payments as $p) {
                fputcsv($handle, [
                    $p->id,
                    $p->bill_id,
                    $p->bill?->rental_id ?? '-',
                    $p->bill?->rental?->user?->name ?? '-',
                    $p->bill?->rental?->user?->email ?? '-',
                    $p->bill?->rental?->user?->phone_number ?? '-',
                    $p->bill?->rental?->property?->name ?? '-',
                    (float) $p->amount,
                    $p->payment_type ?? 'Midtrans',
                    $p->transaction_time ?? $p->created_at->format('Y-m-d H:i:s'),
                    $p->status instanceof PaymentStatus ? $p->status->value : $p->status,
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
