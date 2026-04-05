<?php

namespace App\Http\Resources\Order;

use App\Http\Resources\Product\FileResource;
use App\Traits\RoundsFloats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SingleOrderProductResource extends JsonResource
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
            'product_color_id' => $this->productColor->id,
            'color_code' => $this->productColor->code,
            'total_point' => $this->point,
            'point' => $this->roundValues($this->point / $this->quantity),
            'price_cu' => $this->price_cu,
            'price_gft' => $this->price_gft,
            'quantity' => $this->quantity,
            'name' => $this->productColor->translations?->first()->color_name,
            'files' => FileResource::collection($this->productColor->files),
            'is_in_archive' => (bool) $this->productColor->deleted_at,
            'original_price' => $this->productColor->product->price_cu,
            'original_point' => $this->productColor->product->point
        ];
    }
}
