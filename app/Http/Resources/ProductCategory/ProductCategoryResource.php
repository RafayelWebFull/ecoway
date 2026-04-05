<?php

namespace App\Http\Resources\ProductCategory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductCategoryResource extends JsonResource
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
            'translations' => ProductCategoryTranslationResource::collection($this->translations),
            'slug' => $this->slug,
            'is_active' => $this->is_active,
            'is_top' => $this->is_top,
            'is_deletable' => ! $this->products->count(),
        ];
    }
}
