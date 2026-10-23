<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportStatisticResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'this_month_revenue' => $this->resource['this_month_revenue'],
            'successful_payments' => $this->resource['successful_payments'],
            'occupied_properties' => $this->resource['occupied_properties'],
            'total_properties' => $this->resource['total_properties'],
        ];
    }
}
