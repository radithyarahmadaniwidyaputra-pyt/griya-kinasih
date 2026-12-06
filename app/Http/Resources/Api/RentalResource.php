<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'duration_count' => $this->duration_count ?? 1,
            'status' => $this->status,
            'termination_reason' => $this->termination_reason,
            'terminated_at' => $this->terminated_at?->format('Y-m-d H:i:s'),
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
                    'images' => $this->property->relationLoaded('images')
                        ? $this->property->images->map(fn ($img) => [
                            'id' => $img->id,
                            'image_path' => $img->image_path,
                            'image_url' => asset('storage/' . $img->image_path),
                        ])
                        : [],
                ];
            }),
            'bills' => BillResource::collection($this->whenLoaded('bills')),
            'has_reviewed' => $this->property
                ? $this->property->reviews()->where('user_id', $this->user_id)->exists()
                : false,
            'my_review' => $this->property
                ? (function () {
                    $rev = $this->property->reviews()->where('user_id', $this->user_id)->first();
                    return $rev ? [
                        'id' => $rev->id,
                        'rating' => $rev->rating,
                        'comment' => $rev->comment,
                        'created_at' => $rev->created_at,
                    ] : null;
                })()
                : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
