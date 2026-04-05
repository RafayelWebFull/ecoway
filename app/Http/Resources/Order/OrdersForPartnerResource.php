<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrdersForPartnerResource extends JsonResource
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
            'combined_order_id' => $this->combined_order_id,
            'warehouse_ssid' => $this->warehouse?->ssid ?? null,
            'warehouse_name' => $this->warehouse?->name ?? null,
            'amount' => $this->order_amount,
            'original_amount' => $this->original_amount,
            'point' => $this->point,
            'name' => $this->setting?->name,
            'status' => $this->status,
            'date_time' => $this->created_at,
            'notify_me' => $this->notify_me,
            'currency' => $this->currency,
            'recipient' => $this->recipient,
            'is_cancellable' => isCancellable($this->created_at),
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
            'promotion' => $this->promotionOrder
        ];
    }
}
