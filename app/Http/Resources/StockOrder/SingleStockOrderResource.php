<?php

namespace App\Http\Resources\StockOrder;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SingleStockOrderResource extends JsonResource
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
            'created_at' => $this->created_at,
            'total_amount' => $this->total_amount,
            'user_ssid' => $this->user?->ssid,
            'user_name' => $this->user?->name,
            'status' => $this->status,
            'products' => ProductColorsInStockResource::collection($this->stockOrderProductColors),
        ];
    }
}
