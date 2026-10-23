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
            'amount' => $this->amount,
            'status' => $this->status,
            'payment_type' => $this->payment_type,
            'midtrans_status' => $this->midtrans_status,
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
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
