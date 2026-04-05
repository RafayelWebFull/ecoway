<?php

namespace App\Http\Resources\ProductCategory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FilterProductCategoryResource extends JsonResource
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
            'translations' => count($this->translations) ? ProductCategoryTranslationResource::make($this->translations[0]) : [],
            'slug' => $this->slug,
            'is_active' => $this->is_active,
            'is_top' => $this->is_top,
            'is_deletable' => ! $this->products->count(),
        ];
    }
}
