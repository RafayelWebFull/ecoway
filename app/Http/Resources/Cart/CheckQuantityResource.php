<?php

namespace App\Http\Resources\Cart;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CheckQuantityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_color_id' => $this['product_color_id'],
            'quantity' => (int) $this['quantity'],
            'status' => $this['status'],
            'available_count' => $this['available'] ?? null,
        ];
    }
}
