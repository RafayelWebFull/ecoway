<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BasicInfoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price_cu' => $this->price_cu,
            'price_gft' => $this->price_gft,
            'code' => $this->code,
            'point' => $this->point,
            'slug' => $this->slug,
            'brand_id' => $this->brand_id,
        ];
    }
}
