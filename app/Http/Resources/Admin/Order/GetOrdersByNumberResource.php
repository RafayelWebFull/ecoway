<?php

namespace App\Http\Resources\Admin\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetOrdersByNumberResource extends JsonResource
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
            'user_name' => $this->user?->name,
            'amount_cu' => $this->order_amount,
            'amount_gft' => $this->order_amount_gft,
            'point' => $this->point,
            'status' => $this->status,
            'is_cancellable' => isCancellable($this->created_at),
            'is_main_for_combine' => isMainForCombine($this->combinedOrder, $this->id),
        ];
    }
}
