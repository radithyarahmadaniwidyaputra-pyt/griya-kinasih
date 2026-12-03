<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyReviewStatisticResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_reviews' => $this->resource['total_reviews'],
            'average_rating' => $this->resource['average_rating'],
            'five_star_reviews' => $this->resource['five_star_reviews'],
            'below_three_reviews' => $this->resource['below_three_reviews'],
            'rating_distribution' => $this->resource['rating_distribution'],
        ];
    }
}
