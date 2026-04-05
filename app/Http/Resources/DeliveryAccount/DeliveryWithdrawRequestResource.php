<?php

namespace App\Http\Resources\DeliveryAccount;

use App\Http\Resources\DeliveryAccount\Order\OrdersForDeliveryAccountResource;
use App\Traits\HasCompletedDeliveryRequestTrait;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DeliveryWithdrawRequestResource extends JsonResource
{
    use HasCompletedDeliveryRequestTrait, RoundsFloats;
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->created_at->format('Y-m-d'),
            'delivery_name' => $this->delivery?->name,
            'amount' => $this->roundValues($this->amount),
            'comment' => $this->comment,
            'accepted_status' => $this->accepted_status,
            'status' => $this->status,
            'orders' => OrdersForDeliveryAccountResource::collection($this->orders),
        ];
    }
}
