<?php

namespace App\Http\Resources\CombinedOrder;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CombinedOrderResource extends JsonResource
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
            'local_country_id' => $this->local_country_id,
            'local_country_region_id' => $this->local_country_region_id,
            'shipping_amount' => $this->shipping_amount,
            'receiver_name' => $this->receiver_name,
            'phone_number' => $this->phone_number,
            'address' => $this->address,
            'status' => $this->status,
            'info' => $this->info,
            'is_cancellable' => isCancellable($this->created_at),
            'is_paid_for_delivery' => $this->is_paid_for_delivery,
            'is_paid_by_receiver_wallet' => $this->is_paid_by_receiver_wallet,
        ];
    }
}
