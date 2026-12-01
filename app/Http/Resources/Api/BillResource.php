<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'due_date' => $this->due_date?->format('Y-m-d'),
            'status' => $this->status,
            'period_start' => $this->period_start?->format('Y-m-d'),
            'period_end' => $this->period_end?->format('Y-m-d'),
            'rental' => $this->whenLoaded('rental', function () {
                return [
                    'id' => $this->rental->id,
                    'start_date' => $this->rental->start_date?->format('Y-m-d'),
                    'end_date' => $this->rental->end_date?->format('Y-m-d'),
                    'status' => $this->rental->status,
                    'user' => $this->rental->relationLoaded('user') && $this->rental->user ? [
                        'id' => $this->rental->user->id,
                        'name' => $this->rental->user->name,
                        'email' => $this->rental->user->email,
                        'phone_number' => $this->rental->user->phone_number,
                    ] : null,
                    'property' => $this->rental->relationLoaded('property') && $this->rental->property ? [
                        'id' => $this->rental->property->id,
                        'name' => $this->rental->property->name,
                        'type' => $this->rental->property->type,
                        'price' => $this->rental->property->price,
                        'duration' => $this->rental->property->duration,
                        'address' => $this->rental->property->address,
                        'images' => $this->rental->property->relationLoaded('images')
                            ? $this->rental->property->images->map(fn ($img) => [
                                'id' => $img->id,
                                'image_path' => $img->image_path,
                                'image_url' => asset('storage/' . $img->image_path),
                            ])
                            : [],
                    ] : null,
                ];
            }),
            'payments' => $this->whenLoaded('payments', function () {
                return $this->payments->sortByDesc('created_at')->values()->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'amount' => $payment->amount,
                        'status' => $payment->status,
                        'payment_type' => $payment->payment_type,
                        'midtrans_status' => $payment->midtrans_status,
                        'is_simulated' => $payment->midtrans_status === 'local_simulation',
                        'snap_token' => $payment->snap_token,
                        'redirect_url' => $payment->redirect_url,
                        'transaction_id' => $payment->transaction_id,
                        'transaction_time' => $payment->transaction_time,
                        'settlement_time' => $payment->settlement_time,
                        'created_at' => $payment->created_at,
                    ];
                });
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
