<?php

namespace App\Http\Resources\StockOrder;

use App\Http\Resources\Product\FileResource;
use App\Http\Resources\Product\ProductColorTranslationResource;
use App\Http\Resources\Product\ProductTranslationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductColorsInStockResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stock_id' => $this->stock->id,
            'product_color_id' => $this->stock->productColor->id,
            'translations' => ProductTranslationResource::collection($this->stock->productColor->product->translations),
            'code' => $this->stock->productColor->code,
            'point' => $this->stock->productColor->product->point,
            'amount' => $this->stock->productColor->product->price_cu,
            'files' => FileResource::collection($this->stock->productColor->files),
            'quantity' => $this->count,
            'limit' => $this->stock->count,
        ];
    }
}
