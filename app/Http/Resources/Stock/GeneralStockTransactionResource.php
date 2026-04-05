<?php

namespace App\Http\Resources\Stock;

use App\Enums\StockTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GeneralStockTransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $productColor = $this->productColor()->withTrashed()->first();

        return [
            'id' => $this->id,
            'code' => $productColor ? $productColor->code : '',
            'name' => $productColor ? $productColor->product->translations->first()->name : '',
            'date' => $this->created_at,
            'brand_name' => $productColor ? $productColor->product->brand->translations->first()->name : '',
            'brand_id' => $productColor ? $productColor->product->brand->id : null,
            'loaded_quantity' => $this->stockIdFrom ? null : (int) $this->count,
            'unloaded_quantity' => $this->stockIdFrom ? (int) $this->count : null,
            'delivered_to' => $this->stockIdTo->user->name ?? ucfirst(StockTypeEnum::tryFrom($this->stockIdTo->type)->label()),
            'left_in_stock' => $this->stockIdFrom->count ?? $this->stockIdTo->count ?? null,
        ];
    }


}
