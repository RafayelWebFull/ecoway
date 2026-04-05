<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderSettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'local_country_id' => $this->local_country_id,
            'local_country_name' => $this->localCountry->name,
            'local_country_region_id' => $this->local_country_region_id,
            'local_country_region_name' => $this->localRegion->name,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'phone_number2' => $this->phone_number2,
            'street_name' => $this->street_name,
            'apartment' => $this->apartment,
            'floor' => $this->floor,
            'description' => $this->description,
        ];
    }
}
