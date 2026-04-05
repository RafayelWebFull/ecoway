<?php

namespace App\Http\Resources\Admin\PrivacyManagement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PrivacyManagementPageResource extends JsonResource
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
            'is_active' => $this->is_active,
            'translations' => PrivacyManagementPageTranslationResource::collection($this->translations),
        ];
    }
}
