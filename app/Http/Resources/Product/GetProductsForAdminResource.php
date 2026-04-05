<?php

namespace App\Http\Resources\Product;

use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsForAdminResource extends JsonResource
{
    use UserProductColorAvailabilityTrait;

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
            'code' => $this->code,
            'color_name' => $this->translations[0]->color_name,
            'name' => $this->product->translations[0]->name,
            'brand_id' => $this->product->brand->id,
            'brand_name' => $this->product->brand->translations->first()?->name,
            'price' => $this->product->price_cu,
            'price_gft' => $this->product->price_gft,
            'point' => $this->product->point,
            'is_available' => $this->is_available,
            'is_new' => $this->is_new,
            'is_new_color' => $this->is_new_color,
            'is_bestseller' => $this->is_bestseller,
            'is_restocked' => $this->is_restocked,
            'available_quantity' => $this->getAvailableQuantity($this->id) ?? $this->available_quantity,
            'available_gft_quantity' => $this->getAvailableQuantity($this->id) ?? $this->available_gft,
            'stock_quantity' => $this->stocks->first()->count ?? 0,
            'created_at' => $this->created_at,
            'creator_name' => $this->creator->name,
            'creator_ssid' => $this->creator->ssid,
            'updated_at' => $this->updated_at,
            'modifier_name' => $this->modifier?->name,
            'modifier_ssid' => $this->modifier?->ssid,
        ];
    }
}
