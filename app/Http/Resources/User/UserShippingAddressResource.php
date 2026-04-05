<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserShippingAddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'local_country_id' => $this->local_country_id,
            'local_country_region_id' => $this->local_country_region_id,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'phone_number2' => $this?->phone_number2,
            'street_name' => $this->street_name,
            'apartment' => $this->apartment,
            'floor' => $this?->floor,
            'description' => $this?->description,
        ];
    }
}
