<?php

namespace App\Http\Resources\Brand;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BrandResource extends JsonResource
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
            'translations' => BrandTranslationResource::collection($this->translations),
            'slug' => $this->slug,
            'image' => url($this->file?->name),
            'priority_status' => $this->priority_status,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'created_by' => $this->creator_name,
            'updated_at' => $this->updated_at,
            'changed_by' => $this->modifier_name,
        ];
    }
}
