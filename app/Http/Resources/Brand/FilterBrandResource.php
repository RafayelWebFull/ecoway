<?php

namespace App\Http\Resources\Brand;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class FilterBrandResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $productQuantity = $this->products->count();

        return [
            'id' => $this->id,
            'translations' => count($this->translations) ? BrandTranslationResource::make($this->translations[0]) : [],
            'slug' => $this->slug,
            'image' => url($this->file?->name),
            'priority_status' => $this->priority_status,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'created_by' => $this->creator_name,
            'updated_at' => $this->updated_at,
            'changed_by' => $this->modifier_name,
            'product_quantity' => $productQuantity,
            'is_deletable' => ! $productQuantity,
        ];
    }
}
