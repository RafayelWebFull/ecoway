<?php

namespace App\Http\Resources\BranchAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BranchSingleStockOrderProductsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->stock->productColor->id,
            'name' => $this->stock->productColor->translations->first()?->color_name,
            'code' => $this->stock->productColor->code,
            'point' => $this->stock->productColor->product->point,
            'total_point' => $this->stock->productColor->product->point * $this->count,
            'amount' => $this->stock->productColor->product->price_cu,
            'total_amount' => $this->stock->productColor->product->price_cu * $this->count,
            'quantity' => $this->count,
        ];
    }
}
