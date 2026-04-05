<?php

namespace App\Http\Resources\CombinedOrder;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SingleCombinedOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'combined_order_number' => $this->id,
            'user_name' => $this->user->name,
            'receiver_name' => $this->receiver_name,
            'user_ssid' => $this->user->ssid,
            'user_id' => $this->user->id,
            'phone_number' => $this->phone_number,
            'address' => $this->address,
            'shipping_fee' => $this->shipping_amount,
            'info' => $this->info,
            'status' => $this->status,
            'combine_date' => $this->created_at,
            'local_country_id' => $this->local_country_id,
            'local_country_region_id' => $this->local_country_region_id,
            'orders' => OrderForCombineResource::collection($this->orders),
            'is_cancellable' => isCancellable($this->created_at),
            'is_paid_for_delivery' => $this->is_paid_for_delivery,
            'is_paid_by_receiver_wallet' => $this->is_paid_by_receiver_wallet,
            'is_valid_pay_for_delivery' => isValidForPaidCombinedOrderDelivery($this),
        ];
    }
}
