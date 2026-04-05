<?php

namespace App\Http\Resources\Admin\LadingSection;

use App\Http\Resources\Product\FileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LandingSubSectionResource extends JsonResource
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
            'landing_section_id' => $this->landing_section_id,
            'translations' => LandingSubSectionTranslationResource::collection($this->translations ?? []),
            'files' => FileResource::collection($this->files ?? []),
        ];
    }
}
