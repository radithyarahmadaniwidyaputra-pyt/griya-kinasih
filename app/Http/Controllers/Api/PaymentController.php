<?php

namespace App\Http\Controllers\Api;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\Api\PaymentResource;
use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Enums\RentalStatus;
use Carbon\Carbon;
use App\Enums\Role;
use App\Helpers\GeneralNotification;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['bill.rental.user']);

        if ($request->user()->role !== Role::ADMIN) {
            $query->whereHas('bill.rental', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $payments = $query->latest()->paginate($request->query('per_page', 10));

        return ApiResponse::success(
            'Data pembayaran berhasil diambil.',
            PaymentResource::collection($payments)->response()->getData(true)
        );
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $bill = Bill::with(['rental.user'])->findOrFail($request->bill_id);

        if ($request->user()->role !== \App\Enums\Role::ADMIN && $bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        if ($bill->status === BillStatus::PAID) {
            return ApiResponse::error('Tagihan ini sudah dibayar.', 400);
        }

        $payment = Payment::create([
            'bill_id' => $bill->id,
            'amount' => $bill->amount,
            'status' => PaymentStatus::PENDING,
        ]);

        // Konfigurasi Midtrans
        \Midtrans\Config::$serverKey = config('services.midtrans.server_key');
        \Midtrans\Config::$isProduction = config('services.midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $params = [
            'transaction_details' => [
                'order_id' => $payment->id,
                'gross_amount' => (int) $bill->amount,
            ],
            'customer_details' => [
                'first_name' => $bill->rental->user->name,
                'email' => $bill->rental->user->email,
                'phone' => $bill->rental->user->phone_number ?? '081234567890',
            ],
        ];

        try {
            $snap = \Midtrans\Snap::createTransaction($params);
            
            $payment->update([
                'snap_token' => $snap->token,
                'redirect_url' => $snap->redirect_url,
            ]);

            return ApiResponse::success(
                'Transaksi pembayaran berhasil dibuat.',
                new PaymentResource($payment->load('bill')),
                201
            );
        } catch (\Exception $e) {
            Log::error('Midtrans Error: ' . $e->getMessage());
            
            $payment->update(['status' => PaymentStatus::FAILED]);
            return ApiResponse::error('Gagal membuat transaksi ke Midtrans.', 500);
        }
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $payment->load('bill.rental');

        if ($request->user()->role !== \App\Enums\Role::ADMIN && $payment->bill->rental->user_id !== $request->user()->id) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return ApiResponse::success(
            'Detail pembayaran berhasil diambil.',
            new PaymentResource($payment)
        );
    }

    public function webhook(Request $request): JsonResponse
    {
        \Midtrans\Config::$serverKey = config('services.midtrans.server_key');
        \Midtrans\Config::$isProduction = config('services.midtrans.is_production');
        
        try {
            $notification = new \Midtrans\Notification();
        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $transaction = $notification->transaction_status;
        $type = $notification->payment_type;
        $orderId = $notification->order_id;
        $fraud = $notification->fraud_status;

        $payment = Payment::with(['bill.rental.user'])->where('id', $orderId)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $status = PaymentStatus::PENDING;

        if ($transaction == 'capture') {
            if ($type == 'credit_card') {
                if ($fraud == 'challenge') {
                    $status = PaymentStatus::PENDING;
                } else {
                    $status = PaymentStatus::SUCCESS;
                }
            }
        } else if ($transaction == 'settlement') {
            $status = PaymentStatus::SUCCESS;
        } else if ($transaction == 'pending') {
            $status = PaymentStatus::PENDING;
        } else if ($transaction == 'deny' || $transaction == 'expire' || $transaction == 'cancel') {
            $status = ($transaction == 'expire') ? PaymentStatus::EXPIRED : (($transaction == 'cancel') ? PaymentStatus::CANCELLED : PaymentStatus::FAILED);
        }

        $payment->update([
            'status' => $status,
            'midtrans_status' => $transaction,
            'payment_type' => $type,
            'transaction_time' => $notification->transaction_time,
            'transaction_id' => $notification->transaction_id,
        ]);

        if ($status === PaymentStatus::SUCCESS) {
            $payment->bill->update(['status' => BillStatus::PAID]);

            $rental = $payment->bill->rental;
            if ($rental->status === RentalStatus::PAYMENT) {
                if (Carbon::parse($rental->start_date)->isToday() || Carbon::parse($rental->start_date)->isPast()) {
                    $rental->update(['status' => RentalStatus::ACTIVE]);
                } else {
                    $rental->update(['status' => RentalStatus::PENDING]);
                }
            }

            \App\Models\ActivityLog::log(
                \App\Enums\ActivityType::PAYMENT,
                "{$payment->bill->rental->user->name} menyelesaikan pembayaran tagihan.",
                "Nominal: Rp" . number_format($payment->amount, 0, ',', '.') . ", Tagihan ID: {$payment->bill->id}"
            );

            $payment->bill->rental->user->notify(new GeneralNotification(
                "Pembayaran Berhasil Diterima",
                "Halo {$payment->bill->rental->user->name}, pembayaran Anda sebesar Rp" . number_format($payment->amount, 0, ',', '.') . " untuk tagihan kamar {$payment->bill->rental->property->name} telah berhasil kami terima. Terima kasih!"
            ));
        } else if (in_array($status, [PaymentStatus::FAILED, PaymentStatus::EXPIRED, PaymentStatus::CANCELLED])) {
            $rental = $payment->bill->rental;
            
            $payment->bill->rental->user->notify(new GeneralNotification(
                "Pembayaran Tagihan Gagal/Kedaluwarsa",
                "Halo {$payment->bill->rental->user->name}, pembayaran Anda sebesar Rp" . number_format($payment->amount, 0, ',', '.') . " untuk tagihan kamar {$payment->bill->rental->property->name} berstatus gagal atau telah kedaluwarsa. Silakan lakukan pembayaran ulang jika Anda masih ingin melanjutkan sewa."
            ));

            if ($rental->status === RentalStatus::PAYMENT) {
                $rental->update(['status' => RentalStatus::CANCELLED]);
                
                if ($rental->property->occupied_unit > 0) {
                    $rental->property->decrement('occupied_unit');
                }

                // Tawarkan ke waiting list karena ada slot kosong dari batal bayar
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
                        "Halo {$nextInLine->user->name}, giliran Anda telah tiba! Kamar {$rental->property->name} sekarang tersedia. Silakan lakukan konfirmasi di aplikasi sebelum " . Carbon::now()->addHours(24)->translatedFormat('d F Y H:i') . "."
                    ));
                }
            }
        }

        return response()->json(['message' => 'Callback processed']);
    }
}
