<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductFromBranchStockResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->productColor->id,
            'product_code' => $this->productColor->code,
            'product_name' => $this->productColor->translations->first()?->color_name,
            'brand_name' => $this->productColor->product->brand->translations->first()?->name,
            'price_cu' => $this->productColor->product->price_cu,
            'price_gft' => $this->productColor->product->price_gft,
            'point' => $this->productColor->product->point,
            'main_stock' => $this->main_stock,
            'pickup_stock' => $this->pickup_stock,
            'total_stock' => (int) $this->total_stock,
        ];
    }
}
