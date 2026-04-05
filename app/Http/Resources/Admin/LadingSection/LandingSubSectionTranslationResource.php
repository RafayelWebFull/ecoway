<?php

namespace App\Http\Resources\Admin\LadingSection;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LandingSubSectionTranslationResource extends JsonResource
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
            'title' => $this->title,
            'text' => $this->text,
            'video_link' => $this->video_link,
            'language_id' => $this->language_id,
            'language_code' => $this->language->locale,
        ];
    }
}
