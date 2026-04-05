<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetBranchStockBalanceResource extends JsonResource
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
            'main_stock' => $this->main_stock,
            'pickup_stock' => $this->pickup_stock,
            'total_stock' => $this->total_stock,
        ];
    }
}
