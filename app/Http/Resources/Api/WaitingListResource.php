<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WaitingListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'offered_at' => $this->offered_at,
            'confirmation_deadline_at' => $this->confirmation_deadline_at,
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone_number' => $this->user->phone_number,
                ];
            }),
            'property' => $this->whenLoaded('property', function () {
                return [
                    'id' => $this->property->id,
                    'name' => $this->property->name,
                    'type' => $this->property->type,
                    'price' => $this->property->price,
                    'duration' => $this->property->duration,
                    'address' => $this->property->address,
                    'status' => $this->property->status,
                    'available_units' => max(0, (int) ($this->property->unit ?? 0) - (int) ($this->property->occupied_unit ?? 0)),
                    'images' => $this->property->relationLoaded('images')
                        ? $this->property->images->map(fn ($img) => [
                            'id' => $img->id,
                            'image_path' => $img->image_path,
                            'image_url' => asset('storage/' . $img->image_path),
                        ])
                        : [],
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
