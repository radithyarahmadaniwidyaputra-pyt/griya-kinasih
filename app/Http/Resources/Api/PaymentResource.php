<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'amount' => $this->amount,
            'status' => $this->status,
            'payment_type' => $this->payment_type,
            'midtrans_status' => $this->midtrans_status,
            'is_simulated' => $this->midtrans_status === 'local_simulation',
            'snap_token' => $this->snap_token,
            'redirect_url' => $this->redirect_url,
            'transaction_time' => $this->transaction_time,
            'settlement_time' => $this->settlement_time,
            'expires_at' => $this->expires_at,
            'bill' => $this->whenLoaded('bill', function () {
                return [
                    'id' => $this->bill->id,
                    'amount' => $this->bill->amount,
                    'status' => $this->bill->status,
                    'due_date' => $this->bill->due_date?->format('Y-m-d'),
                    'period_start' => $this->bill->period_start?->format('Y-m-d'),
                    'period_end' => $this->bill->period_end?->format('Y-m-d'),
                    'rental' => $this->bill->relationLoaded('rental') && $this->bill->rental ? [
                        'id' => $this->bill->rental->id,
                        'status' => $this->bill->rental->status,
                        'start_date' => $this->bill->rental->start_date?->format('Y-m-d'),
                        'end_date' => $this->bill->rental->end_date?->format('Y-m-d'),
                        'user' => $this->bill->rental->relationLoaded('user') && $this->bill->rental->user ? [
                            'id' => $this->bill->rental->user->id,
                            'name' => $this->bill->rental->user->name,
                            'email' => $this->bill->rental->user->email,
                            'phone_number' => $this->bill->rental->user->phone_number,
                        ] : null,
                        'property' => $this->bill->rental->relationLoaded('property') && $this->bill->rental->property ? [
                            'id' => $this->bill->rental->property->id,
                            'name' => $this->bill->rental->property->name,
                            'type' => $this->bill->rental->property->type,
                        ] : null,
                    ] : null,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
