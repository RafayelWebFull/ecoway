<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetArchivedProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_color_id' => $this->id,
            'product_id' => $this->product->id,
            'brand_id' => $this->product->brand_id,
            'code' => $this->code,
            'name' => $this->product->translations->first()->name ?? '',
            'price' => $this->product->price_cu,
            'point' => $this->product->point,
            'stock_quantity' => $this->stocks->first()->count ?? 0,
            'created_at' => $this->created_at,
            'creator_name' => $this->creator->name,
            'creator_ssid' => $this->creator->ssid,
            'updated_at' => $this->updated_at,
            'modifier_name' => $this->modifier->name ?? null,
            'modifier_ssid' => $this->modifier->ssid ?? null,
            'archived_at' => $this->deleted_at,
        ];
    }
}
