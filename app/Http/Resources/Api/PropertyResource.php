<?php
namespace App\Http\Resources\Api;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class PropertyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'],
            'type' => $this->resource['type'],
            'price' => $this->resource['price'],
            'address' => $this->resource['address'],
            'description' => $this->resource['description'],
            'status' => $this->resource['status'],
            'unit' => $this->resource['unit'],
            'occupied_unit' => $this->resource['occupied_unit'],
            'available_units' => max(0, (int) ($this->resource['unit'] ?? 0) - (int) ($this->resource['occupied_unit'] ?? 0)),
            'duration' => $this->resource['duration'],
            'average_rating' => $this->resource->reviews()->exists() ? round((float) $this->resource->reviews()->avg('rating'), 1) : 0,
            'reviews_count' => (int) $this->resource->reviews()->count(),
            'created_at' => $this->resource['created_at'],
            'updated_at' => $this->resource['updated_at'],
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'image_path' => $image->image_path,
                        'image_url' => asset('storage/' . $image->image_path),
                        'created_at' => $image->created_at,
                    ];
                });
            }),
            'facilities' => FacilityResource::collection($this->whenLoaded('facilities')),
            'top_review' => $this->whenLoaded('topReview', function () {
                return $this->topReview ? new PropertyReviewResource($this->topReview) : null;
            }),
        ];
    }
}
