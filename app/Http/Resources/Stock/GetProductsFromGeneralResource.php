<?php

namespace App\Http\Resources\Stock;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsFromGeneralResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_color_id' => $this->productColor->id,
            'code' => $this->productColor->code,
            'name' => $this->productColor->product->translations->first()->name ?? '',
            'brand_id' => $this->productColor->product->brand->id,
            'brand_name' => $this->productColor->product->brand->translations->first()->name ?? '',
            'stock_availability' => $this->count,
            'defect_count' => (int) $this->defect_count ?? 0,
            'service_count' => (int) $this->service_count ?? 0,
        ];
    }
}
