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
            'revenue_growth_percent' => $this->resource['revenue_growth_percent'] ?? 0,
            'successful_payments' => $this->resource['successful_payments'],
            'active_tenants' => $this->resource['active_tenants'] ?? 0,
            'pending_bills' => $this->resource['pending_bills'] ?? 0,
            'available_properties' => $this->resource['available_properties'] ?? 0,
            'waiting_list_count' => $this->resource['waiting_list_count'] ?? 0,
            'upcoming_due_bills' => $this->resource['upcoming_due_bills'] ?? 0,
            'expiring_rentals' => $this->resource['expiring_rentals'] ?? 0,
            'occupied_properties' => $this->resource['occupied_properties'],
            'total_properties' => $this->resource['total_properties'],
            'total_units' => $this->resource['total_units'] ?? 0,
            'occupied_units' => $this->resource['occupied_units'] ?? 0,
            'occupancy_rate' => $this->resource['occupancy_rate'] ?? 0,
            'payment_success_rate' => $this->resource['payment_success_rate'] ?? 0,
            'last_6_months' => $this->resource['last_6_months'] ?? [],
        ];
    }
}
