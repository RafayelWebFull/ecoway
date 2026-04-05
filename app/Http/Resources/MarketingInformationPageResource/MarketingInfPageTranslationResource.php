<?php

namespace App\Http\Resources\MarketingInformationPageResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketingInfPageTranslationResource extends JsonResource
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
            'language_id' => $this->language_id,
            'language' => $this->language->name,
            'language_code' => $this->language->locale,
            'title' => $this->title,
            'link' => $this->link,
        ];
    }
}
