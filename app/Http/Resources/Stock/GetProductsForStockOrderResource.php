<?php

namespace App\Http\Resources\Stock;

use App\Enums\StockTypeEnum;
use App\Http\Resources\BranchAccount\BranchProductResource;
use App\Http\Resources\Product\FileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsForStockOrderResource extends JsonResource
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
            'name' => $this->productColor->product->translations->first()->name ?? '',
            'point' => $this->productColor->product->point,
            'amount' => $this->productColor->product->price_cu,
            'files' => FileResource::collection($this->productColor->files),
            'limit' => $this->count,
            'general_stock' => $this->count,
            'store' => $this->productColor->stocks()->where('type', StockTypeEnum::STORE)->value('count'),
            'branches' => BranchProductResource::collection($this->productColor->stocks()
                ->where('product_color_id',$this->productColor->id)
                ->whereNotNull('user_id')
                ->selectRaw('user_id, SUM(count) as total_count')
                ->groupBY("user_id")
                ->with('user:id,name')
                ->get()),
        ];
    }
}
