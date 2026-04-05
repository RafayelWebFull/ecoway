<?php

namespace App\Http\Resources\CombinedOrder;

use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetCombinedOrderResource extends JsonResource
{
    use RoundsFloats;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'combined_order_number' => $this->id,
            'main_order_id' => $this->main_order_id,
            'date' => $this->created_at,
            'order_numbers' => $this->orders->pluck('id')->toArray(),
            'status' => $this->status,
            'sipping_fee' => $this->shipping_amount,
            'is_cancellable' => isCancellable($this->created_at),
            'is_paid_for_delivery' => $this->is_paid_for_delivery,
            'is_paid_by_receiver_wallet' => $this->is_paid_by_receiver_wallet,
            'total_cu_sum' => $this->roundValues($this->calculateTotalCuSum()),
            'total_gft_sum' => $this->roundValues($this->calculateTotalGftSum()),
            'total_owing_sum' => $this->roundValues($this->calculateTotalOwingSum()),
        ];
    }

    /**
     * Calculate the total cu sum for the combined order.
     */
    private function calculateTotalCuSum(): float
    {
        return $this->orders->sum(function ($order) {
            return $order->transactions->sum('total_cu_amount');
        });
    }

    private function calculateTotalGftSum(): float
    {
        return $this->orders->sum(function ($order) {
            return $order->transactions->sum('total_gft_amount');
        });
    }

    private function calculateTotalOwingSum()
    {
        return $this->orders->sum(function ($order) {
            return $order->order_owing_amount + $order->shipping_owing_amount;
        });
    }
}
