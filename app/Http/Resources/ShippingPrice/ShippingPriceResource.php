<?php

namespace App\Http\Resources\ShippingPrice;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ShippingPriceResource extends JsonResource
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
            'local_country_region_id' => $this->localRegion->id,
            'name' => $this->localRegion->name,
            'price' => $this->price,
            'is_active' => $this->is_active,
        ];
    }
}
