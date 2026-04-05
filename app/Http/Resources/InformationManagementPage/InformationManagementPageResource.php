<?php

namespace App\Http\Resources\InformationManagementPage;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class InformationManagementPageResource extends JsonResource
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
            'type' => $this->type,
            'slug' => $this->slug,
            'translations' => InfManagementPageTranslationResource::collection($this->translations),
            'updated_at' => $this->updated_at,
        ];
    }
}
