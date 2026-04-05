<?php

namespace App\Http\Resources\AcademyPageResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AcademyPageResource extends JsonResource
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
            'slug' => $this->slug,
            'translations' => AcademyPageTranslationResource::collection($this->whenLoaded('translations')),
            'sub_pages' => AcademySubPageResource::collection($this->academySubPages),
        ];
    }
}
