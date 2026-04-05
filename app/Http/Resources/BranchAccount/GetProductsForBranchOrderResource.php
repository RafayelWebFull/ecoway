<?php

namespace App\Http\Resources\BranchAccount;

use App\Http\Resources\Product\FileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsForBranchOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->productColor->id,
            'stock_id' => $this->id,
            'code' => $this->productColor->code,
            'price_cu' => $this->productColor->product->price_cu,
            'price_gft' => $this->productColor->product->price_gft,
            'point' => $this->productColor->product->point,
            'name' => $this->productColor->product->translations->first()->name ?? '',
            'files' => FileResource::collection($this->productColor->files),
            'count' => $this->count,
            'promotions' => $this->productColor->promotionProducts->first(),
        ];
    }
}
