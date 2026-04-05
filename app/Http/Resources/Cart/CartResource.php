<?php

namespace App\Http\Resources\Cart;

use App\Http\Resources\Product\ProductColorResource;
use App\Http\Resources\Product\ProductTranslationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CartResource extends JsonResource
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
            'quantity' => $this->quantity,
            'product_color' => ProductColorResource::make($this->productColor),
            'product_translation' => ProductTranslationResource::collection($this->productColor->product->translations),
            'product_price' => $this->productColor->product->price_cu,
            'product_price_gft' => $this->productColor->product->price_gft,
        ];
    }
}
