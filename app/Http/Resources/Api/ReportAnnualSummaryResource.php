<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportAnnualSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'month' => $this->resource['month'],
            'month_name' => $this->resource['month_name'],
            'revenue' => $this->resource['revenue'],
            'successful_payments' => $this->resource['successful_payments'],
            'growth' => $this->resource['growth'],
        ];
    }
}
