<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CombineOrderResource extends JsonResource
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
            'user_id' => $this->user_id,
            'user_ssid' => $this->user->ssid,
            'user_name' => $this->user->name,
            'phone_number' => $this->phone_number,
            'local_country_id' => $this->local_country_id,
            'local_country' => $this->localCountry->name,
            'local_country_region_id' => $this->local_country_region_id,
            'local_country_region' => $this->localRegion->name,
            'shipping_amount' => $this->shipping_amount,
            'address' => $this->address,
            'info' => $this->info,
            'status' => $this->status,
            'combine_date' => $this->created_at,
            'is_cancellable' => isCancellable($this->created_at),
        ];
    }
}
