<?php

namespace App\Http\Resources\Admin\LadingSection;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LandingSectionResource extends JsonResource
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
            'translations' => LandingSectionTranslationResource::collection($this->translations ?? []),
            'sub_sections' => LandingSubSectionResource::collection($this->subSections ?? []),
        ];
    }
}
