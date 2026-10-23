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
                    'user' => $this->rental->relationLoaded('user') ? [
                        'id' => $this->rental->user->id,
                        'name' => $this->rental->user->name,
                    ] : null,
                    'property' => $this->rental->relationLoaded('property') ? [
                        'id' => $this->rental->property->id,
                        'name' => $this->rental->property->name,
                    ] : null,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
