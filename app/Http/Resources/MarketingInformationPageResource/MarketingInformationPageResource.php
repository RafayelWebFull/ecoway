<?php

namespace App\Http\Resources\MarketingInformationPageResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketingInformationPageResource extends JsonResource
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
            'translations' => MarketingInfPageTranslationResource::collection($this->translations),
            'sub_pages' => MarketingInfSubPageResource::collection($this->marketingInfSubPages),
        ];
    }
}
