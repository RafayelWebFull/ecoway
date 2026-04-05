<?php

namespace App\Http\Resources\Promotion;

use App\Http\Resources\Product\FileResource;
use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsForPromotion extends JsonResource
{
    use UserProductColorAvailabilityTrait;
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->productColor->translations->first()->color_name,
            'color_code' => $this->productColor->code,
            'product_color_id' => $this->product_colors_id,
            'discount' => $this->discount_percent,
            'discounted_cu' => $this->discounted_price,
            'discounted_point' => $this->discounted_point,
            'limit' => min($this->productColor->available_quantity, $this->productColor->stocks->first()->count),
            'files' => FileResource::collection($this->productColor->files),
            'price_cu' => $this->productColor->product->price_cu,
            'price_gft' => $this->productColor->product->price_gft,
            'point' => $this->productColor->product->point,
        ];
    }
}
