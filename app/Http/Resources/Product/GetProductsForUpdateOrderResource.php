<?php

namespace App\Http\Resources\Product;

use App\Traits\AuthenticatableResourceHelper;
use App\Traits\UserProductColorAvailabilityTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetProductsForUpdateOrderResource extends JsonResource
{
    use UserProductColorAvailabilityTrait, AuthenticatableResourceHelper;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->product_id,
            'product_color_id' => $this->id,
            'color_code' => $this->code,
            'point' => $this->product->point,
            'price_cu' => $this->product->price_cu,
            'price_gft' => $this->product->price_gft,
            'name' => $this->translations?->first()->color_name,
            'files' => FileResource::collection($this->files),
            'limit' => min($this->getAvailableQuantity($this->id)->quantity ?? $this->available_quantity,$this->stocks->first()->count)
        ];
    }
}
