<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductTranslationResource extends JsonResource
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
            'product_id' => $this->product_id,
            'language_id' => $this->language_id,
            'language' => $this->language_locale,
            'name' => $this->name,
            'section_description_1' => $this->section_description_1,
            'section_title_2' => $this->section_title_2,
            'section_description_2' => $this->section_description_2,
            'section_title_3' => $this->section_title_3,
            'section_description_3' => $this->section_description_3,
            'section_title_4' => $this->section_title_4,
            'section_description_4' => $this->section_description_4,
        ];
    }
}
