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
        $isVerified = !empty($this->resource['phone_number']) && !empty($this->resource['phone_verified_at']);

        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'],
            'email' => $this->resource['email'],
            'phone_number' => $this->resource['phone_number'],
            'phone_verified_at' => $this->resource['phone_verified_at'] ?? null,
            'is_whatsapp_verified' => $isVerified,
            'is_profile_complete' => $isVerified,
            'avatar' => $this->resource['avatar'] ?? null,
            'role' => $this->resource['role'],
            'created_at' => $this->resource['created_at'],
        ];
    }
}
