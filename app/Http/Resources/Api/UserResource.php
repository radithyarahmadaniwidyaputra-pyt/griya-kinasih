<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'email' => $this->resource['email'],
            'phone_number' => $this->resource['phone_number'],
            'is_profile_complete' => !empty($this->resource['phone_number']),
            'role' => $this->resource['role'],
            'created_at' => $this->resource['created_at'],
        ];
    }
}
